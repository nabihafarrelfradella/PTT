# ==============================================================================
# MYFIN - SISTEM KASIR KANTIN BIOMETRIK & MIDTRANS
# Platform : ESP32-S3 (MicroPython)
# Device ID: esp32-kios-01
# ==============================================================================

import time
import network
import json
import usocket as socket
import machine
from machine import Pin, UART
from as608 import AS608

# --- 1. KONFIGURASI JARINGAN & SERVER ---
WIFI_SSID     = "Farrel"
WIFI_FALLBACK = "Wifi Farrel"
WIFI_PASSWORD = "12345678"

SERVER_HOST   = "43.134.28.131"
SERVER_PORT   = 80
DEVICE_ID     = "esp32-kios-01"

UART_TX_PIN   = 17
UART_RX_PIN   = 18

uart = UART(1, baudrate=57600, tx=Pin(UART_TX_PIN), rx=Pin(UART_RX_PIN))
finger = AS608(uart)

SERVER_ADDR = (SERVER_HOST, SERVER_PORT)

def log_msg(msg):
    print(f"[{DEVICE_ID}] {msg}")

def connect_wifi():
    wlan = network.WLAN(network.STA_IF)
    wlan.active(True)
    if wlan.isconnected():
        return True

    for ssid in (WIFI_SSID, WIFI_FALLBACK):
        if not ssid:
            continue
        log_msg(f"Menghubungkan ke Wi-Fi: {ssid}...")
        try:
            wlan.active(False)
            time.sleep_ms(200)
            wlan.active(True)
            time.sleep_ms(200)
            wlan.connect(ssid, WIFI_PASSWORD)
        except Exception as e:
            log_msg(f"Wi-Fi retry: {e}")
            time.sleep_ms(500)
            continue
        for _ in range(30):
            if wlan.isconnected():
                log_msg(f"Wi-Fi Terhubung! IP: {wlan.ifconfig()[0]}")
                return True
            time.sleep_ms(250)

    log_msg("Gagal terhubung ke Wi-Fi!")
    return False

def http_request(path, method="GET", body=None, timeout=2):
    s = None
    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        s.settimeout(timeout)
        s.connect(SERVER_ADDR)

        payload_bytes = json.dumps(body).encode("utf-8") if body else b""
        req = (
            f"{method} {path} HTTP/1.0\r\n"
            f"Host: {SERVER_HOST}\r\n"
            "Content-Type: application/json\r\n"
            "Accept: application/json\r\n"
            f"Content-Length: {len(payload_bytes)}\r\n\r\n"
        ).encode("utf-8") + payload_bytes

        s.send(req)

        response = b""
        while True:
            chunk = s.recv(512)
            if not chunk:
                break
            response += chunk

        s.close()
        s = None

        if b"\r\n\r\n" in response:
            raw_body = response.split(b"\r\n\r\n", 1)[1].decode("utf-8", "ignore")
            s_idx = raw_body.find("{")
            e_idx = raw_body.rfind("}")
            if s_idx != -1 and e_idx != -1:
                return json.loads(raw_body[s_idx:e_idx+1])
        return None
    except Exception as e:
        if s:
            try:
                s.close()
            except Exception:
                pass
        return None

def send_payment(finger_id):
    log_msg(f"Kirim verifikasi ID #{finger_id} ke server...")
    payload = {
        "fingerprint_id": finger_id,
        "device_id": DEVICE_ID
    }
    res = http_request("/api/biometric/verify", "POST", payload, timeout=4)
    if res and res.get("status") == "success":
        nama = res.get("student", {}).get("name", "Pelanggan")
        total = res.get("transaction", {}).get("total_amount", 0)
        log_msg(f"[SUKSES] Lunas Rp {int(total):,} ({nama})")
        return True
    elif res and res.get("status") == "identified":
        nama = res.get("student", {}).get("name", "Pelanggan")
        log_msg(f"[TERDETEKSI] Mahasiswa: {nama} (Tidak ada pesanan pending)")
        return False
    else:
        pesan = res.get("message", "Gagal") if res else "Server Timeout"
        log_msg(f"[GAGAL] {pesan}")
        return False

# --- ENROLLMENT DARI WEB ---
def report_step(step, attempt):
    res = http_request("/api/biometric/enroll-progress", "POST", {"step": step, "attempt": attempt}, timeout=2)
    return not (res and res.get("cancelled"))

def is_cancelled():
    res = http_request("/api/biometric/enroll-status", "GET", timeout=2)
    return res is not None and res.get("status") not in ("waiting_device", "scanning")

def wait_finger(timeout_s=20):
    start = time.time()
    while time.time() - start < timeout_s:
        if is_cancelled():
            return "cancel"
        if finger.get_image():
            return "ok"
        time.sleep_ms(30)
    return "timeout"

def wait_lift(timeout_s=8):
    start = time.time()
    while time.time() - start < timeout_s:
        if not finger.get_image():
            return True
        time.sleep_ms(30)
    return True

def capture(slot):
    return finger.image_2_tz(slot=slot)

def execute_enroll(session_data):
    user_id = session_data.get("user_id")
    slot_id = int(session_data.get("slot_id") or session_data.get("target_slot") or 1)
    user_name = session_data.get("name", "Mahasiswa")

    log_msg(f"Mulai Enrollment Slot #{slot_id} ({user_name})")

    for attempt in range(1, 4):
        if not report_step("step1_wait", attempt):
            return

        res = wait_finger(20)
        if res == "cancel" or res == "timeout":
            http_request("/api/biometric/enroll-finish", "POST", {"user_id": user_id, "slot_id": slot_id, "success": False, "message": "Batal/Timeout"})
            return

        report_step("step1_process", attempt)
        if not capture(1):
            wait_lift()
            continue

        # --- CEK DUPLIKASI SIDIK JARI (TIDAK MEMPENGARUHI KASIR KARENA HANYA BERJALAN SAAT PENDAFTARAN) ---
        existing_slot, score = finger.search(start=0, count=127)
        if existing_slot is not None and score > 20 and existing_slot != slot_id:
            log_msg(f"Duplikasi Terdeteksi! Sudah terdaftar di Slot #{existing_slot} (Score: {score})")
            http_request("/api/biometric/enroll-finish", "POST", {
                "user_id": user_id,
                "slot_id": slot_id,
                "success": False,
                "is_duplicate": True,
                "existing_slot": existing_slot,
                "message": f"Sidik jari ini sudah terdaftar di Slot #{existing_slot} pada akun lain!"
            })
            wait_lift()
            return

        report_step("step2_lift", attempt)
        wait_lift()
        time.sleep_ms(300)

        report_step("step2_wait", attempt)
        res = wait_finger(20)
        if res != "ok":
            http_request("/api/biometric/enroll-finish", "POST", {"user_id": user_id, "slot_id": slot_id, "success": False, "message": "Batal/Timeout"})
            return

        report_step("step2_process", attempt)
        if not capture(2):
            wait_lift()
            continue

        if finger.create_model() and finger.store_model(page_id=slot_id, slot=1):
            log_msg(f"Pendaftaran Sukses Slot #{slot_id}!")
            http_request("/api/biometric/enroll-finish", "POST", {"user_id": user_id, "slot_id": slot_id, "success": True})
            time.sleep(1)
            return

        wait_lift()

    http_request("/api/biometric/enroll-finish", "POST", {"user_id": user_id, "slot_id": slot_id, "success": False, "message": "Gagal 3x"})

# --- MAIN LOOP (ULTRA SAT-SET: RESPON < 0.5s) ---
def main():
    wlan = network.WLAN(network.STA_IF)
    connect_wifi()

    last_hb_time = 0
    power_off = False
    log_msg("Scanner Biometrik Siap! Tempelkan jari kapan saja...")

    while True:
        try:
            if not wlan.isconnected():
                connect_wifi()
                time.sleep_ms(500)
                continue

            # 1. SCAN JARI SEGERA (Hanya aktif jika tidak dalam mode Standby OFF wireless)
            if not power_off and finger.get_image():
                if finger.image_2_tz(slot=1):
                    finger_id, score = finger.search(start=0, count=50)
                    if finger_id is not None and score > 20:
                        log_msg(f"Cocok Slot #{finger_id} (Score: {score}) -> Mengirim pembayaran...")
                        send_payment(finger_id)
                        time.sleep(2)
                    else:
                        log_msg("Sidik jari belum terdaftar!")
                        http_request("/api/biometric/payment-progress", "POST", {
                            "status": "rejected",
                            "line1": "STATUS: DITOLAK",
                            "line2": "Sidik jari belum terdaftar di sistem",
                            "dot": "red"
                        }, timeout=1)
                        time.sleep(1)
                else:
                    time.sleep_ms(200)

            # 2. HEARTBEAT + KONTROL WIRELESS (ON/OFF/RESTART/ENROLL) TIAP 1.5 DETIK
            now_ms = time.ticks_ms()
            if time.ticks_diff(now_ms, last_hb_time) >= 1500:
                last_hb_time = now_ms
                status_data = http_request(f"/api/esp32/status?device_id={DEVICE_ID}", "GET", timeout=1)
                if status_data:
                    mode = status_data.get("mode", "idle")
                    if mode == "restart":
                        log_msg("Menerima perintah RESTART wireless dari Mobile App...")
                        time.sleep_ms(300)
                        machine.reset()
                    elif mode == "standby_off":
                        if not power_off:
                            log_msg("Mode Standby OFF aktif (dari Mobile App).")
                        power_off = True
                    else:
                        if power_off:
                            log_msg("Perangkat aktif kembali (Mode ON).")
                        power_off = False
                        if mode == "enroll":
                            enroll_session = status_data.get("enroll", {})
                            execute_enroll(enroll_session)
                            last_hb_time = time.ticks_ms()

            time.sleep_ms(15)

        except KeyboardInterrupt:
            log_msg("Dihentikan pengguna.")
            break
        except Exception as e:
            print(f"[LOOP ERROR]: {e}")
            time.sleep_ms(500)

if __name__ == "__main__":
    main()
