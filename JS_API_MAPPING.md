# 🔗 خريطة ربط ملفات الـ JS مع الـ API Endpoints

يوضح هذا الملف العلاقة بين ملفات JavaScript في الواجهة الأمامية وملفات PHP في الواجهة الخلفية (Backend)، وكيف يتم إرسال واستقبال البيانات بينهما.

---

## 🛠️ الأداة المركزية للربط (api-client.js)
جميع ملفات المشروع تستخدم دالة موحدة تُسمى `fetchAPI` (أو `uploadFile` للملفات) موجودة في `JS/api-client.js`.
*   **الوظيفة:** تقوم بإضافة الـ `BASE_URL` تلقائياً، وتمرير الـ `CSRF Token` للأمان، ومعالجة ردود الـ JSON.

---

## 📄 1. ملف Login.js
يتحكم في عملية تسجيل الدخول.
*   **الرابط (Endpoint):** `/api/auth/login.php`
*   **الطريقة (Method):** `POST`
*   **البيانات المرسلة:** البريد الإلكتروني، كلمة المرور، وخيار "تذكرني".
*   **طريقة الربط:** `fetch()` مع إرسال الـ `credentials: 'include'` للحفاظ على الجلسة (Session).

---

## 📄 2. ملف Dashboard.js
يعرض إحصائيات المدير العام وإدارة المشاريع.
*   **الروابط المرتبطة:**
    *   `/api/dashboard/admin_stats.php` (GET) - لجلب الأرقام والإحصائيات العامة.
    *   `/api/projects/list.php` (GET) - لعرض قائمة المشاريع.
    *   `/api/projects/create.php` (POST) - لإضافة مشروع جديد.
    *   `/api/projects/update.php` (PUT) - لتعديل مشروع موجود.
    *   `/api/projects/delete.php` (DELETE) - لحذف مشروع.

---

## 📄 3. ملف Profile.js
يدير بيانات الشركة والمستخدمين.
*   **الروابط المرتبطة:**
    *   `/api/company/profile.php` (GET) - جلب بيانات الشركة.
    *   `/api/company/update.php` (POST) - تحديث بيانات الشركة.
    *   `/api/company/upload-logo.php` (POST) - رفع شعار الشركة (باستخدام `uploadFile`).
    *   `/api/users/list.php` (GET) - جلب قائمة الموظفين.
    *   `/api/users/create.php` (POST) - إضافة موظف جديد.
    *   `/api/users/update.php` (PUT) - تعديل بيانات موظف.
    *   `/api/users/delete.php` (DELETE) - حذف موظف.

---

## 📄 4. ملف hr-dashboard.js
مخصص لإدارة الموظفين والوكلاء من قبل قسم الموارد البشرية.
*   **الروابط المرتبطة:**
    *   `/api/hr/dashboard_stats.php` (GET) - إحصائيات الموظفين.
    *   `/api/users/list.php?role=agent` (GET) - جلب الوكلاء فقط.
    *   `/api/users/create.php` (POST) & `/api/users/update.php` (PUT).

---

## 📄 5. ملف properities.js & project-units.js
إدارة الوحدات العقارية والصور الخاصة بها.
*   **الروابط المرتبطة:**
    *   `/api/units/list.php` (GET) - جلب الوحدات لمشروع معين.
    *   `/api/units/create.php` (POST) & `/api/units/update.php` (PUT).
    *   `/api/units/images/list.php` (GET) - جلب صور الوحدة.
    *   `/api/units/images/upload.php` (POST) - رفع صور جديدة للوحدة.
    *   `/api/units/images/delete.php` (POST/DELETE) - حذف صورة.

---

## 📄 6. ملف clients.js & customers.js
إدارة العملاء والعملاء المحتملين.
*   **الروابط المرتبطة:**
    *   `/api/clients/list.php` (GET) - جلب قائمة العملاء.
    *   `/api/clients/create.php` (POST) - إضافة عميل جديد.
    *   `/api/clients/update.php` (PUT) - تعديل بيانات عميل.

---

## 📄 7. ملف notifications.js
نظام التنبيهات.
*   **الروابط المرتبطة:**
    *   `/api/notifications/list.php` (GET) - جلب التنبيهات غير المقروءة.
    *   `/api/notifications/mark_read.php` (POST) - تحديد التنبيه كمقروء.
    *   `/api/notifications/delete.php` (POST) - حذف التنبيه.

---

## 📄 8. ملف subscription-signup.js
عملية تسجيل شركة جديدة بالكامل.
*   **الرابط الرئيسي:** `/api/company/register.php` (POST)
*   **طريقة الربط:** يرسل كائن JSON ضخم يحتوي على (بيانات الشركة + بيانات المدير + خطة الاشتراك) في طلب واحد **Atomic Transaction**.

---

## 💡 كيف يتم الربط؟ (الملخص التقني)
1.  **الطلب (Request):** يقوم الـ JS بجمع البيانات من الفورم (Form) وتحويلها إلى `JSON` عبر `JSON.stringify()`.
2.  **الإرسال:** يتم استخدام `fetchAPI(url, { method, body })` لإرسال البيانات.
3.  **الاستقبال (Response):** يقوم الـ PHP بمعالجة الطلب وإرجاع رد بصيغة JSON تحتوي على:
    *   `success`: (true/false)
    *   `data`: البيانات المطلوبة.
    *   `message`: رسالة نجاح أو خطأ.
4.  **التحديث:** يقوم الـ JS باستلام الرد وتحديث واجهة المستخدم (DOM) فوراً دون تحميل الصفحة.
