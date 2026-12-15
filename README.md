# Msarat Wasel API - مسارات الوصل

Backend API لنظام حجز العقارات مبني بـ **Laravel 12 + PHP 8.3**

## 🏗️ التقنيات

- **Laravel 12** - PHP Framework
- **PHP 8.3** - Enums, Typed Properties, Match Expressions
- **Laravel Sanctum** - API Token Authentication
- **PostgreSQL** - Database (Supabase)
- **Redis** - Caching, Rate Limiting, Queues
- **Firebase Admin** - Push Notifications (FCM)
- **Moyasar** - Payment Gateway
- **Nabda** - OTP SMS Service

## 📋 المتطلبات

- PHP >= 8.3
- Composer
- Redis
- PostgreSQL (Supabase)

## 🚀 التشغيل

### التطوير المحلي

```bash
# 1. نسخ ملف البيئة
cp .env.example .env

# 2. تعديل إعدادات قاعدة البيانات في .env
# DB_CONNECTION=pgsql
# DB_HOST=db.bforhkwobcgcqcqwnydo.supabase.co
# DB_PORT=5432
# DB_DATABASE=postgres
# DB_USERNAME=postgres
# DB_PASSWORD=your_password

# 3. تثبيت الحزم
composer install

# 4. توليد مفتاح التطبيق
php artisan key:generate

# 5. تشغيل السيرفر
php artisan serve

# 6. تشغيل Queue Worker (في terminal منفصل)
php artisan queue:work redis
```

### Docker

```bash
# بناء وتشغيل
docker compose up -d

# إيقاف
docker compose down
```

## 📁 هيكل المشروع

```
app/
├── Enums/          # BookingStatus, UserRole, PaymentMethod, etc.
├── Events/         # BookingCreated, BookingStatusChanged, BookingCancelled
├── Http/
│   ├── Controllers/Api/V1/   # 16 Controller
│   ├── Middleware/            # Admin, Owner, ForceJson
│   ├── Requests/              # Form Validation (Auth, Booking, Property, etc.)
│   └── Resources/             # API Resources (JSON formatting)
├── Jobs/           # SendPushNotification
├── Models/         # 15 Eloquent Models
├── Services/       # Business Logic (17 Services)
└── Traits/         # ApiResponse
```

## 🔗 API Endpoints

Base URL: `http://localhost:8000/api/v1`

### المصادقة (Auth)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| POST | `/auth/register` | تسجيل مستخدم جديد |
| POST | `/auth/login` | تسجيل دخول |
| POST | `/auth/otp/send` | إرسال OTP |
| POST | `/auth/otp/verify` | التحقق من OTP |
| POST | `/auth/refresh` | تجديد Token |
| POST | `/auth/logout` | تسجيل خروج |
| DELETE | `/auth/account` | حذف الحساب |

### المستخدمين (Users)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | `/users/me` | الملف الشخصي |
| PUT | `/users/me` | تحديث الملف |
| PUT | `/users/me/complete-profile` | إكمال الملف |
| POST | `/users/me/avatar` | رفع صورة |
| PUT | `/users/me/fcm-token` | تحديث FCM Token |
| GET | `/users` | كل المستخدمين (Admin) |

### العقارات (Properties)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | `/properties` | قائمة العقارات |
| GET | `/properties/{id}` | تفاصيل عقار |
| GET | `/properties/featured` | عقارات مميزة |
| GET | `/properties/by-city/{cityId}` | حسب المدينة |
| GET | `/properties/by-category/{category}` | حسب الفئة |
| POST | `/properties` | إضافة عقار (Admin) |
| PUT | `/properties/{id}` | تعديل عقار (Admin) |
| DELETE | `/properties/{id}` | حذف عقار (Admin) |

### الغرف (Rooms)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| GET | `/properties/{id}/rooms` | غرف عقار |
| GET | `/rooms/{id}` | تفاصيل غرفة |
| GET | `/rooms/available` | غرف متاحة |
| POST | `/properties/{id}/rooms` | إضافة غرفة (Admin) |

### الحجوزات (Bookings)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| POST | `/bookings` | إنشاء حجز |
| GET | `/bookings/my` | حجوزاتي |
| GET | `/bookings/{id}` | تفاصيل حجز |
| PUT | `/bookings/{id}/cancel` | إلغاء حجز |
| GET | `/bookings` | كل الحجوزات (Admin) |
| PUT | `/bookings/{id}/status` | تحديث الحالة (Admin) |

### المدفوعات (Payments)
| Method | Endpoint | الوصف |
|--------|----------|-------|
| POST | `/payments/initiate` | بدء الدفع |
| GET | `/payments/{bookingId}/status` | حالة الدفع |

### المفضلة، التقييمات، الإشعارات، الكوبونات، الدعم الفني
_(راجع `php artisan route:list` للقائمة الكاملة - 85 endpoint)_

## 🔒 المصادقة

يستخدم **Laravel Sanctum** لإصدار API tokens:

```bash
# Header
Authorization: Bearer {your-token}
```

## 📊 شكل الاستجابة

```json
{
  "success": true,
  "message": "Success",
  "data": { ... },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 100,
    "last_page": 7
  }
}
```

## ⚡ الأداء

- **OPcache** مفعّل للإنتاج
- **Redis Caching** للبيانات المتكررة (Categories: 30 min, Properties: 5 min, Banners: 15 min)
- **Rate Limiting**: Public 60/min, Auth 120/min, Admin 200/min
- **Queue Workers** للإشعارات والعمليات الثقيلة
- يتحمل **10,000+ مستخدم نشط شهرياً** على سيرفر 1GB RAM

## 🧪 الاختبارات

```bash
php artisan test
```

## 📜 License

Private - All rights reserved.
