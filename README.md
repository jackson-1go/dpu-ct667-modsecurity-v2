# ModSecurity WAF with Laravel Backend

ระบบ Web Application Firewall (WAF) ที่ใช้ OWASP/modsecurity-crs ร่วมกับ Laravel web application สำหรับการป้องกันการโจมตีทางเว็บ

## 🏗️ สถาปัตยกรรมระบบ

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│                 │    │                 │    │                 │    │                 │
│   Client/User   │───▶│   WAF (Nginx)   │───▶│  Laravel App    │───▶│   MySQL DB      │
│                 │    │  ModSecurity    │    │                 │    │                 │
└─────────────────┘    └─────────────────┘    └─────────────────┘    └─────────────────┘
```

## 📁 โครงสร้างโปรเจค

```
mod_security_v2/
├── docker-compose.yaml         # การจัดการ containers
├── README.md                   # เอกสารโปรเจค
├── waf-nginx-crs/             # WAF Configuration
│   ├── Dockerfile
│   └── logs/
└── web-server/                # Laravel Application
    ├── Dockerfile
    ├── composer.json
    ├── artisan
    ├── app/
    ├── routes/
    ├── database/
    └── ...
```

## 🚀 การติดตั้งและรัน

### Prerequisites
- Docker และ Docker Compose
- Git

### การรันระบบ

1. **Clone repository**
```bash
git clone https://github.com/jackson-1go/dpu-ct667-modsecurity.git
cd dpu-ct667-modsecurity/mod_security_v2
```

2. **สร้างและรัน containers**
```bash
docker-compose up -d
```

3. **ตรวจสอบสถานะ containers**
```bash
docker-compose ps
```

### Services ที่รัน

- **WAF (Nginx + ModSecurity)**: `http://localhost` (Port 80)
- **Laravel Application**: ผ่าน WAF เท่านั้น
- **MySQL Database**: Internal network
- **phpMyAdmin**: `http://localhost:8081`

## 🔧 การกำหนดค่า

### WAF Configuration
- ใช้ OWASP Core Rule Set (CRS) v3.3
- การป้องกัน SQL Injection, XSS, Command Injection
- Rate limiting และ IP blocking
- Logging ทุกการโจมตี

### Laravel Application
- Framework: Laravel 10
- Database: MySQL 8.0
- API Endpoints สำหรับทดสอบ
- Authentication และ Session management

## 🧪 การทดสอบความปลอดภัย

### 1. SQL Injection Testing ด้วย SQLMap

**Prerequisites:**
```bash
# macOS
brew install sqlmap

# Ubuntu/Debian
sudo apt-get install sqlmap
```

**การทดสอบ:**
```bash
# ทดสอบ SQL Injection บน API endpoint
sqlmap -u "http://localhost/api/users" \
  --data="username=test&password=123456" \
  --batch --dbs

# ทดสอบด้วยเทคนิค bypass WAF
sqlmap -u "http://localhost/api/users" \
  --data="username=test&password=123456" \
  --batch --tamper=space2comment \
  --random-agent --level=3 --risk=2
```

**ผลลัพธ์ที่คาดหวัง:**
- WAF จะบล็อกการโจมตี SQL Injection
- ได้รับ HTTP 403 Forbidden
- ไม่สามารถเข้าถึงฐานข้อมูลได้

### 2. SQL Injection Bypass ด้วย Hex Encoding

**สร้างไฟล์ทดสอบ:**
```python
# hex_injection.py
#!/usr/bin/env python3
import requests
import binascii

# SQL Injection payload แบบ normal
normal_payload = "1' OR '1'='1"

# แปลง payload เป็น Hex
hex_payload = binascii.hexlify(normal_payload.encode('utf-8')).decode('utf-8')

print(f"Normal Payload: {normal_payload}")
print(f"Hex Payload: {hex_payload}")

# Test with different hex encoding methods
payloads = [
    f"0x{hex_payload}",                    # Basic Hex
    f"UNHEX('{hex_payload}')",             # MySQL UNHEX function
    ''.join([f"CHAR(0x{hex(ord(c))[2:]})" for c in normal_payload]),  # Concatenated hex chars
    f"CONV(HEX('{normal_payload}'), 16, 10)"  # MySQL HEX function bypass
]

base_url = "http://localhost/api/users"

for i, payload in enumerate(payloads, 1):
    print(f"\n--- Test {i}: {payload[:50]}... ---")
    
    data = {"username": payload, "password": "test123"}
    
    try:
        response = requests.post(base_url, data=data, timeout=5)
        print(f"Status: {response.status_code}")
        print(f"Response: {response.text[:200]}...")
        
    except requests.exceptions.RequestException as e:
        print(f"Error: {e}")
```

**การรันทดสอบ:**
```bash
python3 hex_injection.py
```

**ผลลัพธ์ที่คาดหวัง:**
- WAF ตรวจจับ Hex-encoded payloads ได้
- ทุก test case ได้รับ HTTP 403 Forbidden
- ระบบป้องกัน bypass attempts ได้อย่างมีประสิทธิภาพ

### 3. Load Testing ด้วย wrk

**Prerequisites:**
```bash
# macOS
brew install wrk

# Ubuntu/Debian
sudo apt-get install wrk
```

**สร้างไฟล์ POST request:**
```lua
-- POST.lua
wrk.method = "POST"
wrk.body   = "username=normaluser&password=password123"
wrk.headers["Content-Type"] = "application/x-www-form-urlencoded"
```

**การทดสอบ:**
```bash
# ทดสอบ GET requests - 10,000+ requests ใน 1 นาที
wrk -t10 -c100 -d60s --timeout=10s http://localhost/

# ทดสอบ POST requests ไปยัง API
wrk -t10 -c100 -d60s --timeout=10s -s POST.lua http://localhost/api/users
```

**ผลลัพธ์ที่คาดหวัง:**
- **GET Requests**: ~40,000+ requests ใน 1 นาที
- **POST Requests**: ~50,000+ requests ใน 1 นาที
- ระบบสามารถรองรับ high traffic ได้
- WAF ทำงานปกติแม้ในสภาวะ high load

## 📊 ผลการทดสอบ

### สรุปการทดสอบความปลอดภัย

| การทดสอบ | สถานะ | ผลลัพธ์ |
|----------|-------|---------|
| SQL Injection (SQLMap) | ✅ ผ่าน | WAF บล็อกได้ 100% |
| Hex Encoding Bypass | ✅ ผ่าน | WAF ตรวจจับได้ทั้งหมด |
| Load Testing | ✅ ผ่าน | รองรับ 700-900 req/sec |

### การตรวจสอบ Logs
```bash
# ตรวจสอบ WAF logs
docker logs dpu-waf-nginx-crs | tail -50

# ตรวจสอบ Laravel logs
docker exec -it dpu-web cat storage/logs/laravel.log
```

## 🛠️ การ Troubleshooting

### ปัญหาที่พบบ่อย

1. **Containers ไม่สามารถเริ่มได้**
```bash
docker-compose down
docker-compose up --build -d
```

2. **ไม่สามารถเข้าถึงเว็บได้**
```bash
# ตรวจสอบ port ที่ใช้งาน
netstat -an | grep :80
```

3. **Database connection error**
```bash
# รอให้ MySQL เริ่มงานเสร็จ
docker-compose logs db
```

## 📝 หมายเหตุ

- ระบบนี้เหมาะสำหรับการศึกษาและทดสอบเท่านั้น
- ไม่ควรใช้ในระบบ production โดยไม่มีการปรับแต่งเพิ่มเติม
- การทดสอบ penetration ควรทำในสภาพแวดล้อมที่ควบคุมได้เท่านั้น

## 🔗 ข้อมูลอ้างอิง

- [OWASP ModSecurity Core Rule Set](https://owasp.org/www-project-modsecurity-core-rule-set/)
- [Laravel Documentation](https://laravel.com/docs)
- [Docker Compose Documentation](https://docs.docker.com/compose/)
- [SQLMap Documentation](https://sqlmap.org/)

---
**ผู้พัฒนา:** Jackson-1go  
**หลักสูตร:** CT667 Penetration Testing  
**สถาบัน:** Dhurakij Pundit University