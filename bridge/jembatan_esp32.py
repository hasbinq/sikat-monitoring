"""
Jembatan serial antara aplikasi monitoring (Laravel) dan ESP32 maket pick-to-light.

Jalankan di komputer gudang yang tersambung USB ke ESP32:
    pip install pyserial
    python jembatan_esp32.py            # port dicari otomatis (CP210x/CH340)
    python jembatan_esp32.py --port COM7

Endpoint (hanya mendengarkan 127.0.0.1 kecuali --host diubah):
    POST /nyala  {"rak": 5..9}   -> kirim "ON:<rak>"  ke ESP32
    POST /padam                  -> kirim "OFF"       ke ESP32
    GET  /status                 -> kirim "PING", balas status koneksi

Firmware yang dipakai: iot_firmware/esp32_pick_to_light.ino (perintah ON:<n>, OFF, PING).
"""
import argparse
import json
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

try:
    import serial
    import serial.tools.list_ports
except ImportError:  # pragma: no cover
    serial = None

RAK_VALID = {5, 6, 7, 8, 9}
_kunci = threading.Lock()
_koneksi = None
_port = None


def cari_port():
    if serial is None:
        return None
    for p in serial.tools.list_ports.comports():
        teks = f"{p.description} {p.manufacturer or ''}".upper()
        if any(k in teks for k in ("CP210", "CH340", "SILICON LABS", "USB SERIAL")):
            return p.device
    return None


def kirim(perintah: str) -> tuple[bool, str]:
    global _koneksi
    if serial is None:
        return False, "Paket pyserial belum terpasang."
    with _kunci:
        try:
            if _koneksi is None or not _koneksi.is_open:
                port = _port or cari_port()
                if not port:
                    return False, "ESP32 tidak ditemukan pada port USB."
                _koneksi = serial.serial_for_url(port, 115200, timeout=0.5)  # mendukung COMx, /dev/ttyUSBx, dan loop:// untuk uji
            _koneksi.write((perintah + "\n").encode())
            _koneksi.flush()
            balasan = _koneksi.readline().decode(errors="ignore").strip()
            return True, balasan or "Perintah terkirim."
        except Exception as e:  # koneksi putus: coba lagi pada perintah berikutnya
            try:
                if _koneksi:
                    _koneksi.close()
            finally:
                _koneksi = None
            return False, f"Gagal mengirim ke ESP32: {e}"


class Handler(BaseHTTPRequestHandler):
    def _balas(self, kode, data):
        body = json.dumps(data).encode()
        self.send_response(kode)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _json(self):
        n = int(self.headers.get("Content-Length") or 0)
        try:
            return json.loads(self.rfile.read(n) or b"{}")
        except json.JSONDecodeError:
            return {}

    def do_POST(self):
        if self.path == "/nyala":
            rak = self._json().get("rak")
            if rak not in RAK_VALID:
                return self._balas(422, {"ok": False, "pesan": "Nomor rak harus 5–9."})
            ok, pesan = kirim(f"ON:{rak}")
            return self._balas(200 if ok else 503, {"ok": ok, "pesan": pesan})
        if self.path == "/padam":
            ok, pesan = kirim("OFF")
            return self._balas(200 if ok else 503, {"ok": ok, "pesan": pesan})
        self._balas(404, {"ok": False, "pesan": "Endpoint tidak dikenal."})

    def do_GET(self):
        if self.path == "/status":
            ok, pesan = kirim("PING")
            return self._balas(200 if ok else 503, {"ok": ok, "pesan": pesan})
        self._balas(404, {"ok": False, "pesan": "Endpoint tidak dikenal."})

    def log_message(self, fmt, *args):
        print("[jembatan]", fmt % args)


def main():
    global _port
    ap = argparse.ArgumentParser()
    ap.add_argument("--port", help="Port serial ESP32, mis. COM7 atau /dev/ttyUSB0")
    ap.add_argument("--host", default="127.0.0.1")
    ap.add_argument("--listen", type=int, default=8090)
    a = ap.parse_args()
    _port = a.port
    print(f"Jembatan ESP32 aktif di http://{a.host}:{a.listen} (port serial: {_port or 'otomatis'})")
    ThreadingHTTPServer((a.host, a.listen), Handler).serve_forever()


if __name__ == "__main__":
    main()
