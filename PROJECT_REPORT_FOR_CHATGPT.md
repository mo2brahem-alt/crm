# تقرير المشروع لفهمه داخل ChatGPT

آخر تحديث: 2026-05-12

## 1) ملخص سريع

هذا المشروع هو نظام ERP عربي مبني لإدارة:

- العملاء
- المشاريع
- عروض الأسعار
- العقود
- المطالبات
- الفواتير
- التحصيلات والإيصالات
- حسابات الشركة
- طلبات التغيير CR
- بوابة العميل
- ملفات دراسة المشروع
- الإشعارات
- التحليلات المالية داخل الداشبورد

النظام يدعم أدوارًا متعددة:

- `admin`
- `staff`
- `client`

ويحتوي على بوابة عميل مقيدة الصلاحيات بحيث يرى العميل فقط مشاريعه وما يخصها.

---

## 2) التقنيات المستخدمة

### Backend

- PHP `8.2+`
- Laravel `12`
- Inertia Laravel
- Sanctum
- Ziggy

### Frontend

- Vue 3
- Inertia Vue 3
- Vite
- Tailwind CSS
- Lucide Icons
- VueUse Motion
- ECharts / Vue-ECharts
- `pdfjs-dist` لمعاينة PDF داخل البوابة

### Testing / Dev

- PHPUnit
- Laravel Pint

---

## 3) بنية المشروع العامة

### المسارات

- [C:\xampp\htdocs\erp\routes\web.php](C:\xampp\htdocs\erp\routes\web.php)
- [C:\xampp\htdocs\erp\routes\auth.php](C:\xampp\htdocs\erp\routes\auth.php)

### Controllers الأساسية

داخل:

- [C:\xampp\htdocs\erp\app\Http\Controllers](C:\xampp\htdocs\erp\app\Http\Controllers)

أهمها:

- `DashboardController`
- `ClientController`
- `ProjectController`
- `QuotationController`
- `ContractController`
- `ClaimController`
- `InvoiceController`
- `PaymentReceiptController`
- `CompanyAccountController`
- `ChangeRequestController`
- `ChangeRequestMessageController`
- `ProjectStudyFileController`
- `NotificationController`

### Models الأساسية

داخل:

- [C:\xampp\htdocs\erp\app\Models](C:\xampp\htdocs\erp\app\Models)

أهمها:

- `User`
- `Client`
- `Project`
- `ProjectStage`
- `ProjectAttachment`
- `ProjectPayment`
- `ProjectCostPayment`
- `PaymentReceipt`
- `Quotation`
- `QuotationItem`
- `Contract`
- `ContractPaymentSchedule`
- `Claim`
- `ClaimItem`
- `Invoice`
- `InvoiceItem`
- `CompanyAccount`
- `CompanyAccountTransaction`
- `ChangeRequest`
- `ChangeRequestAttachment`
- `ChangeRequestMessage`
- `ChangeRequestMessageAttachment`
- `ProjectStudyFile`
- `ProjectStudyFileActivity`
- `ExchangeRate`

### Services الأساسية

داخل:

- [C:\xampp\htdocs\erp\app\Services](C:\xampp\htdocs\erp\app\Services)

أهمها:

- `DashboardAnalyticsService`
- `DashboardFinancialMetricsService`
- `CurrencyConversionService`
- `PortalNotificationService`
- `ClientPortfolioService`
- `ProjectStudyFileService`
- `ContractWorkflowService`
- `CompanyAccountLedgerService`
- `ClaimSettlementService`
- `WordDocumentExporter`

### واجهة Vue

داخل:

- [C:\xampp\htdocs\erp\resources\js](C:\xampp\htdocs\erp\resources\js)

أقسام مهمة:

- `Pages`
- `Components`
- `Layouts`

---

## 4) نظام الصلاحيات والأدوار

### نموذج المستخدم

الملف:

- [C:\xampp\htdocs\erp\app\Models\User.php](C:\xampp\htdocs\erp\app\Models\User.php)

الأدوار:

- `admin`
- `staff`
- `client`

يوجد ارتباط بين المستخدم والعميل عبر:

- `users.client_id`

### قواعد الوصول

المنطق الأساسي موجود في:

- [C:\xampp\htdocs\erp\app\Http\Controllers\Controller.php](C:\xampp\htdocs\erp\app\Http\Controllers\Controller.php)

أهم المساعدات:

- `ensureInternalUser()`
- `ensureAdminUser()`
- `ensureClientAccess($clientId)`
- `visibleClientId()`
- `isClientPortalUser()`

المعنى العملي:

- `admin` و`staff` مستخدمون داخليون
- `client` يرى فقط بيانات العميل المرتبط به
- أي عرض لمشروع أو فاتورة أو مطالبة أو ملف داخل البوابة يجب أن يكون مقيدًا على `client_id` الصحيح

---

## 5) الوحدات الأساسية في النظام

### 5.1 العملاء

- حفظ بيانات العميل الأساسية
- ربط العميل بمستخدم بوابة العميل
- ربط العميل بالمشاريع والعروض والعقود والمطالبات والفواتير

### 5.2 المشاريع

الملف المركزي:

- [C:\xampp\htdocs\erp\app\Models\Project.php](C:\xampp\htdocs\erp\app\Models\Project.php)

المشروع يحتوي على:

- بيانات عامة
- عملة
- سعر
- تكلفة
- ربح
- نسبة ربح
- تواريخ
- حالة
- مراحل تنفيذ
- مرفقات
- ملفات دراسة
- دفعات
- طلبات تغيير
- مطالبات
- فواتير

### 5.3 عروض الأسعار

- `Quotation` و`QuotationItem`
- تمثل العرض التجاري قبل التعاقد
- يمكن ربطها بالمشروع والعقد

### 5.4 العقود

- `Contract` و`ContractPaymentSchedule`
- أساس القيمة التعاقدية
- يمكن توليد مشروع ومطالبات وفواتير منها عبر `ContractWorkflowService`

### 5.5 المطالبات

- `Claim` و`ClaimItem`
- مرتبطة غالبًا بجدولة دفعات العقد
- تُستخدم لمتابعة المستحقات والتحصيل

### 5.6 الفواتير

- `Invoice` و`InvoiceItem`
- تحتوي على `total`, `paid_amount`, `due_amount`, `status`
- تُستخدم كمصدر مهم في التحليلات والتحصيل

### 5.7 التحصيلات

- `ProjectPayment`
- `PaymentReceipt`

المفهوم:

- `ProjectPayment` يمثل الدفعة/الاستحقاق/السجل المالي المرتبط بالمشروع أو المطالبة
- `PaymentReceipt` يمثل التحصيل الفعلي المسجل

### 5.8 حسابات الشركة

- `CompanyAccount`
- `CompanyAccountTransaction`

الهدف:

- ربط التحصيل الفعلي بحساب شركة محدد
- حساب الرصيد من الرصيد الافتتاحي + الحركات
- منع تعديل الرصيد يدويًا بدون أثر محاسبي

### 5.9 طلبات التغيير CR

- `ChangeRequest`
- `ChangeRequestAttachment`
- `ChangeRequestMessage`
- `ChangeRequestMessageAttachment`

المفهوم الحالي:

- الإدارة يمكنها إنشاء CR داخليًا
- العميل من بوابته يستطيع إرسال مهمة/طلب تعديل على مشروعه
- يتم تسجيله كـ CR فعلي
- يوجد Workflow للحالة، التقدم، المحادثة، والمرفقات

### 5.10 ملفات دراسة المشروع

- `ProjectStudyFile`
- `ProjectStudyFileActivity`

الهدف:

- رفع ملفات دراسة المشروع
- السماح للعميل باستعراضها فقط عند التفعيل
- العرض يتم عبر روابط محمية وتسجيل نشاط المشاهدة

---

## 6) أهم العلاقات بين الكيانات

### العميل

- `Client hasMany Projects`
- `Client hasOne/Many Users` عمليًا المستخدم العميل يرتبط بـ `client_id`

### المشروع

- `Project belongsTo Client`
- `Project belongsTo Quotation`
- `Project belongsTo Contract`
- `Project hasMany ProjectStages`
- `Project hasMany ProjectAttachments`
- `Project hasMany ProjectStudyFiles`
- `Project hasMany ProjectPayments`
- `Project hasMany ProjectCostPayments`
- `Project hasMany ChangeRequests`
- `Project hasMany Claims`
- `Project hasMany Invoices`

### العقد

- `Contract belongsTo Client`
- `Contract belongsTo Project`
- `Contract hasMany ContractPaymentSchedules`

### المطالبة

- `Claim belongsTo Project`
- `Claim belongsTo Client`
- `Claim belongsTo ContractPaymentSchedule`
- `Claim may belongTo ChangeRequest`
- `Claim hasMany ProjectPayments`

### الفاتورة

- `Invoice belongsTo Project`
- `Invoice belongsTo Client`
- `Invoice belongsTo ContractPaymentSchedule`
- `Invoice may belongTo ChangeRequest`

### دفعات المشروع والتحصيل

- `ProjectPayment belongsTo Project`
- `ProjectPayment may belongTo Claim`
- `ProjectPayment hasMany PaymentReceipts`

### حسابات الشركة

- `CompanyAccount hasMany Claims`
- `CompanyAccount hasMany Invoices`
- `CompanyAccount hasMany PaymentReceipts`
- `CompanyAccount hasMany CompanyAccountTransactions`

### طلبات التغيير

- `ChangeRequest belongsTo Project`
- `ChangeRequest hasMany Attachments`
- `ChangeRequest hasMany Messages`
- `ChangeRequest hasMany Claims`
- `ChangeRequest hasMany Invoices`

---

## 7) أهم الـ workflows داخل النظام

### 7.1 دورة العمل التجارية

المنطق المعتاد:

1. إنشاء عميل
2. إنشاء عرض سعر
3. قبول العرض
4. إنشاء عقد
5. اعتماد/تفعيل العقد
6. إنشاء مشروع أو ربطه
7. إنشاء جدول دفعات
8. توليد مطالبات وفواتير
9. تسجيل تحصيلات وإيصالات
10. متابعة التنفيذ والطلبات والتغييرات

### 7.2 Workflow العقود

الخدمة:

- [C:\xampp\htdocs\erp\app\Services\ContractWorkflowService.php](C:\xampp\htdocs\erp\app\Services\ContractWorkflowService.php)

المهمة:

- مزامنة المشروع
- إنشاء/مزامنة مطالبات
- إنشاء/مزامنة فواتير
- الاعتماد على جداول الدفعات `ContractPaymentSchedule`

### 7.3 Workflow التحصيل

المصدر الحقيقي للتحصيل حسب البنية الحالية:

1. `PaymentReceipt` إن وُجد
2. `Invoice.paid_amount` كـ fallback
3. `ProjectPayment` في بعض الحالات

### 7.4 Workflow طلبات التغيير من العميل

1. العميل يفتح مشروعه
2. يرسل مهمة/طلب تعديل
3. يسجل الطلب كـ `ChangeRequest`
4. يصل إشعار للإدارة
5. الإدارة تعتمد الطلب أو تبدأ التنفيذ
6. الإدارة والعميل يمكنهما التراسل داخل الطلب
7. يمكن طلب مرفقات أو متطلبات من العميل
8. العميل يتلقى إشعارات ويرى نسبة الإنجاز

---

## 8) بوابة العميل

المنطق الأساسي موجود بشكل رئيسي في:

- [C:\xampp\htdocs\erp\app\Http\Controllers\ProjectController.php](C:\xampp\htdocs\erp\app\Http\Controllers\ProjectController.php)
- [C:\xampp\htdocs\erp\app\Services\ClientPortfolioService.php](C:\xampp\htdocs\erp\app\Services\ClientPortfolioService.php)

### ما الذي يراه العميل

- مشاريعه فقط
- مراحل المشروع
- العقد والمطالبات والفواتير الخاصة بمشروعه
- المحصل والمتبقي
- ملفات دراسة المشروع المسموح بها
- المرفقات المسموح بها
- طلبات التغيير الخاصة بمشروعه

### ما الذي لا يجب أن يراه العميل

- التكلفة الداخلية
- الربح
- نسبة الربح
- حسابات الشركة الداخلية
- الملاحظات الإدارية الحساسة

### ملاحظة مهمة

الـ backend نفسه يشكل البيانات بشكل مختلف بين:

- المستخدم الداخلي
- مستخدم بوابة العميل

وهذا مهم لأن الإخفاء ليس فقط على الواجهة، بل على الاستجابة نفسها.

---

## 9) التحليلات المالية والداشبورد

### الخدمات

- [C:\xampp\htdocs\erp\app\Services\DashboardAnalyticsService.php](C:\xampp\htdocs\erp\app\Services\DashboardAnalyticsService.php)
- [C:\xampp\htdocs\erp\app\Services\DashboardFinancialMetricsService.php](C:\xampp\htdocs\erp\app\Services\DashboardFinancialMetricsService.php)

### الفكرة العامة

الداشبورد لا تعتمد فقط على `project.price`، بل على:

- العقود
- المطالبات
- الفواتير
- التحصيلات
- دفعات المشروع
- التكاليف الفعلية أو البديلة

### أهم المؤشرات

- عدد العملاء
- عدد المشاريع
- المشاريع الجارية
- المشاريع المتأخرة
- المشاريع القريبة من التسليم
- القيمة التعاقدية التقديرية
- المحصل المحقق
- المتبقي التقديري
- التكاليف المحققة
- الربح أو الخسارة المحققة

### العملات

النظام يدعم تحليلًا ماليًا موحدًا داخل الداشبورد بعملة:

- `EGP`

حتى لو كانت البيانات الأصلية في:

- `USD`
- `SAR`
- `EGP`

وذلك عبر:

- [C:\xampp\htdocs\erp\app\Services\CurrencyConversionService.php](C:\xampp\htdocs\erp\app\Services\CurrencyConversionService.php)
- وجدول `exchange_rates`

### قاعدة محاسبية مهمة

- التحصيل الفعلي يتحول بتاريخ التحصيل
- التكلفة الفعلية تتحول بتاريخ الدفع
- المتبقي التقديري يمكن حسابه بسعر اليوم الحالي

---

## 10) الإشعارات

### البنية

- Laravel Database Notifications
- جرس إشعارات في الواجهة
- صوت إشعار مخصص

الخدمة:

- [C:\xampp\htdocs\erp\app\Services\PortalNotificationService.php](C:\xampp\htdocs\erp\app\Services\PortalNotificationService.php)

الواجهة:

- [C:\xampp\htdocs\erp\resources\js\Components\Notifications\NotificationCenter.vue](C:\xampp\htdocs\erp\resources\js\Components\Notifications\NotificationCenter.vue)

### حالات الإشعار الحالية

- عرض سعر جديد
- عقد جديد
- اعتماد العقد
- تفعيل العقد
- مطالبة جديدة
- فاتورة جديدة
- تسجيل إيصال
- مشاركة ملف دراسة مشروع
- إرسال طلب تعديل من العميل
- تحديث طلب التعديل
- رسائل داخل طلب التعديل
- مشاهدة ملف دراسة مشروع

### الصوت

الملف:

- [C:\xampp\htdocs\erp\public\audio\universfield-new-notification.mp3](C:\xampp\htdocs\erp\public\audio\universfield-new-notification.mp3)

ملاحظة:

المتصفح غالبًا لا يشغل الصوت إلا بعد أول تفاعل من المستخدم.

---

## 11) المستندات والطباعة والتصدير

### الطباعة

يوجد دعم لطباعة:

- عروض الأسعار
- العقود
- المطالبات
- الفواتير
- الإيصالات

عبر قوالب Blade داخل:

- [C:\xampp\htdocs\erp\resources\views\print](C:\xampp\htdocs\erp\resources\views\print)

### التصدير إلى Word

يوجد دعم حالي لتصدير بعض المستندات إلى Word عبر:

- [C:\xampp\htdocs\erp\app\Services\WordDocumentExporter.php](C:\xampp\htdocs\erp\app\Services\WordDocumentExporter.php)

---

## 12) ملفات دراسة المشروع والحماية

الخدمة:

- [C:\xampp\htdocs\erp\app\Services\ProjectStudyFileService.php](C:\xampp\htdocs\erp\app\Services\ProjectStudyFileService.php)

### السلوك

- فقط المستخدم المصرح له يمكنه العرض
- العميل لا يرى إلا الملفات التي `is_client_viewable = true`
- الروابط ليست raw storage URLs
- توجد روابط signed / protected للعرض
- توجد Watermark ومحاولات حماية عملية

### القيد التقني

منع لقطات الشاشة 100% غير ممكن على الويب، لكن تم تطبيق:

- إخفاء الروابط المباشرة
- Viewer مخصص
- Watermark
- منع أزرار تنزيل وطباعة من الواجهة قدر الإمكان

---

## 13) حسابات الشركة

### الجداول

- `company_accounts`
- `company_account_transactions`

### الفكرة

الإدارة تعرف قنوات التحصيل مثل:

- بنك
- كاش
- محفظة
- إنستا باي

والرصيد لا يعتمد فقط على رقم محفوظ، بل على:

- رصيد افتتاحي
- حركات داخلية وخارجية

### الخدمة

- [C:\xampp\htdocs\erp\app\Services\CompanyAccountLedgerService.php](C:\xampp\htdocs\erp\app\Services\CompanyAccountLedgerService.php)

---

## 14) أهم الصفحات في الواجهة

داخل:

- [C:\xampp\htdocs\erp\resources\js\Pages](C:\xampp\htdocs\erp\resources\js\Pages)

### صفحات رئيسية

- `Dashboard.vue`
- `Clients/*`
- `Projects/*`
- `Quotations/*`
- `Contracts/*`
- `Claims/*`
- `Invoices/*`
- `PaymentReceipts/*`
- `CompanyAccounts/*`
- `ChangeRequests/*`
- `Projects/StudyFiles/*`
- `Auth/*`

### Layouts

- `AppShell.vue`
- `GuestLayout.vue`

### مكونات مهمة

- `AppSidebar.vue`
- `AppTopbar.vue`
- `PageHeader.vue`
- `NotificationCenter.vue`

---

## 15) وضع الموبايل والواجهة

المشروع شهد تعديلات مهمة على:

- القائمة الجانبية
- البطاقات
- الجداول
- كروت المشاريع والعملاء
- واجهة الدخول

### ملاحظات مفيدة

- بعض القوائم الكبيرة تعتمد على horizontal scroll
- في الموبايل تم تبسيط بعض الكروت لتقليل التشتيت
- بعض الجداول لا تزال أنسب للديسكتوب من الهاتف بطبيعتها

---

## 16) الاختبارات الحالية

يوجد اختبار آلي فعلي داخل:

- [C:\xampp\htdocs\erp\tests](C:\xampp\htdocs\erp\tests)

أمثلة:

- `ClientPortalAccessTest`
- `ClientPortalChangeRequestTest`
- `ChangeRequestConversationTest`
- `DashboardCurrencyAnalyticsTest`
- `CurrencyConversionServiceTest`
- اختبارات auth/profile الافتراضية

هذا يعني أن المشروع ليس مجرد CRUD فقط، بل فيه جزء جيد من التحقق الآلي.

---

## 17) ملاحظات تشغيل وتطوير

### التشغيل المحلي على ويندوز

```bash
composer install
npm install
php artisan migrate
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8001
npm run dev -- --host 127.0.0.1 --port 5174
```

على PowerShell قد تحتاج:

```bash
cmd /c npm run dev -- --host 127.0.0.1 --port 5174
```

### الإنتاج

- تم استخدام SFTP في النشر
- web root الفعلي في الإنتاج هو مجلد `public`
- توجد ملاحظات سابقة على الصلاحيات عند الرفع إلى `/home/pm/public_html`

---

## 18) نقاط يجب أن يعرفها ChatGPT قبل اقتراح أي تعديل

1. هذا مشروع قائم فعلًا وليس مشروعًا تجريبيًا.
2. توجد بيانات حقيقية ويجب عدم استخدام:
   - `migrate:fresh`
   - `db:seed`
   - `truncate`
3. أي تعديل على قاعدة البيانات يجب أن يكون additive فقط عبر migrations آمنة.
4. بوابة العميل حساسة جدًا من ناحية الصلاحيات، ويجب عدم كشف:
   - التكلفة
   - الربح
   - البيانات الإدارية الداخلية
5. التحليلات المالية لها منطق محاسبي خاص وتحويل عملات تاريخي.
6. ملفات دراسة المشروع محمية ويجب الحفاظ على مسار العرض الآمن.
7. طلبات التغيير أصبحت workflow فعلي بين العميل والإدارة مع إشعارات ورسائل ومرفقات.

---

## 19) Prompt جاهز يمكن إعطاؤه لـ ChatGPT

يمكن استخدام النص التالي مع ChatGPT لفهم المشروع بسرعة:

> هذا مشروع ERP عربي قائم مبني على Laravel 12 + Vue 3 + Inertia + Vite + Tailwind.  
> يحتوي على وحدات العملاء، المشاريع، عروض الأسعار، العقود، جداول دفعات العقود، المطالبات، الفواتير، التحصيلات والإيصالات، حسابات الشركة، طلبات التغيير CR، بوابة العميل، وملفات دراسة المشروع.  
> يوجد نظام أدوار `admin`, `staff`, `client` مع ربط المستخدم العميل بـ `client_id` وقواعد backend تمنع العميل من رؤية بيانات غيره.  
> بوابة العميل تعرض فقط المشاريع والمستندات والمطالبات والفواتير وطلبات التغيير الخاصة به، وتخفي التكلفة والربح والبيانات الداخلية.  
> طلبات التغيير يمكن إنشاؤها من العميل على مشروعه، وتتحول إلى CR فعلي مع إشعارات، وحالة، ونسبة إنجاز، ومحادثة بين العميل والإدارة، ومرفقات.  
> النظام يحتوي على داشبورد مالي وتحليلي يعتمد على العقود والمطالبات والفواتير والتحصيلات، مع تحويل العملات إلى EGP داخل التحليلات فقط عبر أسعار صرف تاريخية.  
> توجد وحدة Company Accounts لربط التحصيل بحسابات الشركة ودفتر حركة محاسبي.  
> توجد ملفات Study Files للمشروع مع عرض آمن للعميل عبر Viewer وروابط محمية وWatermark.  
> أريد منك تحليل أي جزء سأرسله لك من هذا المشروع مع الحفاظ على البنية الحالية وعدم اقتراح أوامر مدمرة مثل migrate:fresh أو db:seed.

---

## 20) ملفات مرجعية مهمة جدًا لبدء أي تحليل

- [C:\xampp\htdocs\erp\routes\web.php](C:\xampp\htdocs\erp\routes\web.php)
- [C:\xampp\htdocs\erp\app\Http\Controllers\ProjectController.php](C:\xampp\htdocs\erp\app\Http\Controllers\ProjectController.php)
- [C:\xampp\htdocs\erp\app\Services\ClientPortfolioService.php](C:\xampp\htdocs\erp\app\Services\ClientPortfolioService.php)
- [C:\xampp\htdocs\erp\app\Services\DashboardAnalyticsService.php](C:\xampp\htdocs\erp\app\Services\DashboardAnalyticsService.php)
- [C:\xampp\htdocs\erp\app\Services\DashboardFinancialMetricsService.php](C:\xampp\htdocs\erp\app\Services\DashboardFinancialMetricsService.php)
- [C:\xampp\htdocs\erp\app\Services\PortalNotificationService.php](C:\xampp\htdocs\erp\app\Services\PortalNotificationService.php)
- [C:\xampp\htdocs\erp\app\Services\ProjectStudyFileService.php](C:\xampp\htdocs\erp\app\Services\ProjectStudyFileService.php)
- [C:\xampp\htdocs\erp\app\Services\CompanyAccountLedgerService.php](C:\xampp\htdocs\erp\app\Services\CompanyAccountLedgerService.php)
- [C:\xampp\htdocs\erp\app\Services\ContractWorkflowService.php](C:\xampp\htdocs\erp\app\Services\ContractWorkflowService.php)
- [C:\xampp\htdocs\erp\app\Models\Project.php](C:\xampp\htdocs\erp\app\Models\Project.php)
- [C:\xampp\htdocs\erp\app\Models\ChangeRequest.php](C:\xampp\htdocs\erp\app\Models\ChangeRequest.php)
- [C:\xampp\htdocs\erp\app\Http\Middleware\HandleInertiaRequests.php](C:\xampp\htdocs\erp\app\Http\Middleware\HandleInertiaRequests.php)

