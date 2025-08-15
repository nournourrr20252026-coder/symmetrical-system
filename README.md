# مشروع Laravel - نظام التسجيل API

## نظرة عامة
مشروع Laravel يحتوي على ثلاث APIs للتسجيل:
1. فحص البريد الإلكتروني وإنشاء جلسة
2. التحقق من رمز التأكيد
3. إنشاء كلمة المرور وإنهاء التسجيل

## المتطلبات
- PHP 8.1+
- Composer
- SQLite (أو MySQL)

## التثبيت

### 1. تثبيت التبعيات
```bash
composer install
```

### 2. إعداد البيئة
```bash
cp .env.example .env
php artisan key:generate
```

### 3. إعداد قاعدة البيانات
```bash
touch database/database.sqlite
php artisan migrate
```

### 4. تشغيل الخادم
```bash
php artisan serve
```

## APIs المتاحة

### 1. POST /api/signup/check
فحص البريد الإلكتروني وإنشاء جلسة جديدة

**المدخلات:**
```json
{
    "email": "user@example.com"
}
```

**المخرجات:**
```json
{
    "success": true,
    "session": "session_id_here",
    "message": "Verification code sent to email",
    "debug_code": "123456"
}
```

### 2. POST /api/signup/verify
التحقق من رمز التأكيد

**المدخلات:**
```json
{
    "session": "session_id_from_previous_step",
    "code": "123456"
}
```

**المخرجات:**
```json
{
    "success": true,
    "session": "new_session_id",
    "message": "Code verified successfully"
}
```

### 3. POST /api/signup/password
إنشاء كلمة المرور وإنهاء التسجيل

**المدخلات:**
```json
{
    "session": "session_id_from_previous_step",
    "password": "SecurePassword123!"
}
```

**المخرجات:**
```json
{
    "success": true,
    "token": "api_token_here",
    "user": {
        "id": 1,
        "name": "user",
        "email": "user@example.com"
    },
    "message": "User created successfully"
}
```

## هيكل قاعدة البيانات

### جدول signup_sessions
- `id`: المعرف الأساسي
- `session_id`: معرف الجلسة (فريد)
- `email`: البريد الإلكتروني
- `step`: مرحلة التسجيل الحالية
- `expires_at`: تاريخ انتهاء الصلاحية
- `created_at`, `updated_at`: تواريخ الإنشاء والتحديث

### جدول verification_codes
- `id`: المعرف الأساسي
- `session_id`: معرف الجلسة (مفتاح خارجي)
- `code`: رمز التحقق (6 أرقام)
- `expires_at`: تاريخ انتهاء الصلاحية
- `is_used`: حالة الاستخدام
- `created_at`, `updated_at`: تواريخ الإنشاء والتحديث

### جدول users
- `id`: المعرف الأساسي
- `name`: اسم المستخدم
- `email`: البريد الإلكتروني (فريد)
- `password`: كلمة المرور المشفرة
- `email_verified_at`: تاريخ تأكيد البريد الإلكتروني
- `created_at`, `updated_at`: تواريخ الإنشاء والتحديث

## الأمان والحماية

### التحقق من البيانات
- تحقق صارم من صحة البريد الإلكتروني
- تحقق من قوة كلمة المرور
- تحقق من صحة رموز التحقق

### Rate Limiting
- حد أقصى 5 محاولات في الدقيقة لفحص البريد الإلكتروني
- حد أقصى 5 محاولات في الدقيقة للتحقق من الكود
- حد أقصى 3 محاولات في الدقيقة لإنشاء كلمة المرور

### انتهاء الصلاحية
- جلسات التسجيل تنتهي صلاحيتها خلال 30 دقيقة
- رموز التحقق تنتهي صلاحيتها خلال 10 دقائق

## اختبار APIs

### مثال باستخدام curl:

```bash
# 1. فحص البريد الإلكتروني
curl -X POST http://localhost:8000/api/signup/check \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"test@example.com"}'

# 2. التحقق من الكود
curl -X POST http://localhost:8000/api/signup/verify \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"session":"session_id","code":"123456"}'

# 3. إنشاء كلمة المرور
curl -X POST http://localhost:8000/api/signup/password \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"session":"session_id","password":"SecurePassword123!"}'
```

## الملفات المهمة

### Controllers
- `app/Http/Controllers/SignupController.php`: تحكم في عمليات التسجيل

### Models
- `app/Models/SignupSession.php`: نموذج جلسات التسجيل
- `app/Models/VerificationCode.php`: نموذج رموز التحقق
- `app/Models/User.php`: نموذج المستخدمين

### Form Requests
- `app/Http/Requests/CheckEmailRequest.php`: تحقق من البريد الإلكتروني
- `app/Http/Requests/VerifyCodeRequest.php`: تحقق من رمز التأكيد
- `app/Http/Requests/SetPasswordRequest.php`: تحقق من كلمة المرور

### Migrations
- `database/migrations/*_create_signup_sessions_table.php`
- `database/migrations/*_create_verification_codes_table.php`

### Routes
- `routes/api.php`: تعريف مسارات APIs

## ملاحظات التطوير

1. في بيئة الإنتاج، يجب إزالة `debug_code` من استجابة API الأول
2. يجب إعداد خدمة إرسال البريد الإلكتروني الفعلية
3. يمكن إضافة المزيد من طبقات الأمان حسب الحاجة
4. يُنصح بإضافة logging مفصل للعمليات الحساسة

## الترخيص
هذا المشروع مفتوح المصدر ومتاح للاستخدام والتطوير.

