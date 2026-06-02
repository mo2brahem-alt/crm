# Figma Mobile UX Proposal Spec

آخر تحديث: 2026-05-12

## رابط ملف Figma الحالي

- [ERP Mobile UX Proposal - Arabic RTL](https://www.figma.com/design/DrU9zF4z19vvNTm6PqoRuz)

## ملاحظة مهمة

تم إنشاء ملف Figma بالفعل، لكن لم يكتمل الرسم داخله لأن Figma MCP أوقف الكتابة بسبب:

- `Starter plan tool call limit`

لذلك هذا الملف هو **spec تنفيذي كامل** مبني على الواجهة الحالية في المشروع، وجاهز للنقل إلى Figma بنفس الهيكل فور توفر الكتابة مرة أخرى.

---

## 1) الهدف من الـ proposal

هذا المقترح لا يعيد اختراع المنتج من الصفر، بل يحسن **نسخة الموبايل فقط** مع الحفاظ على:

- هوية الديسكتوب الحالية
- الـ header الحالي
- هيكل النظام والوحدات القائمة
- منطق الصلاحيات الحالي

الهدف هو جعل نسخة الهاتف:

- أوضح
- أخف بصريًا
- أسرع في الفهم
- أسهل في الوصول للإجراءات
- أكثر احترافية في RTL
- مناسبة لبيئة ERP حقيقية

---

## 2) صفحات Figma المقترحة

عند استكمال الملف داخل Figma، يُنصح ببنائه على الصفحات التالية:

### `00 Overview`

تحتوي على:

- الهدف
- المشاكل الحالية
- مبادئ التحسين
- mobile tokens
- light/dark directions
- developer notes

### `01 Navigation & Dashboard`

تحتوي على:

- mobile header
- mobile nav drawer
- dashboard mobile
- KPI cards
- chart wrappers

### `02 Lists & Finance`

تحتوي على:

- list/card pattern
- projects mobile cards
- clients mobile cards
- claims/invoices/receipts cards
- company account financial cards

### `03 Client Portal & CR`

تحتوي على:

- client portal home
- project mobile detail
- study files list
- secure viewer
- CR list
- CR conversation thread

### `04 Forms & Actions`

تحتوي على:

- create/edit form pattern
- sticky submit
- bottom action sheet
- mobile section accordion
- validation / helper states

---

## 3) مراجعة سريعة للبنية الحالية

الواجهة الحالية مبنية على:

- [C:\xampp\htdocs\erp\resources\js\Layouts\AppShell.vue](C:\xampp\htdocs\erp\resources\js\Layouts\AppShell.vue)
- [C:\xampp\htdocs\erp\resources\js\Components\AppTopbar.vue](C:\xampp\htdocs\erp\resources\js\Components\AppTopbar.vue)
- [C:\xampp\htdocs\erp\resources\js\Components\AppSidebar.vue](C:\xampp\htdocs\erp\resources\js\Components\AppSidebar.vue)
- [C:\xampp\htdocs\erp\resources\css\app.css](C:\xampp\htdocs\erp\resources\css\app.css)

وتعتمد حاليًا على:

- glass surfaces
- rounded corners
- Arabic RTL
- `Cairo` و`IBM Plex Sans Arabic`
- بطاقات `StatCard`
- عناوين `PageHeader`
- wrappers مثل:
  - `DataTableShell`
  - `FilterToolbar`

المشكلة ليست في غياب نظام تصميم، بل في أن بعض الصفحات على الموبايل ما زالت:

- تعتمد على توزيع ديسكتوب مضغوط
- تعرض بيانات كثيرة دفعة واحدة
- تستخدم جداول أو بطاقات تحتاج اختزالًا أفضل
- تُكدّس الفلاتر والإجراءات بطريقة مرهقة على العرض الضيق

---

## 4) Mobile design system adjustments

## الألوان

يجب الحفاظ على الطابع الحالي:

- `teal`
- `cyan`
- `blue`
- `slate`
- `white glass surfaces`

لكن على الموبايل نحتاج:

- contrast أعلى
- text أقل رمادية
- badges أوضح
- cards أخف من حيث الضوضاء

### ألوان مقترحة

- Primary: `teal-700`
- Primary soft: `teal-500`
- Accent: `blue-600`
- Info: `cyan-500`
- Success: `emerald-600`
- Warning: `amber-600`
- Danger: `rose-600`
- Ink: `slate-900`
- Soft text: `slate-600`
- Border: `slate-200`

## typography

### عربي

- `Cairo` للعناوين والواجهة الأساسية

### English / numbers / tokens

- `IBM Plex Sans`
- `IBM Plex Mono` للقيم التقنية أو الأكواد أو التواريخ المركبة عند الحاجة

## spacing

### mobile tokens

- `page padding`: `px-4`
- `section gap`: `gap-4`
- `card padding`: `p-4`
- `large card padding`: `p-5`
- `header block padding`: `p-4`
- `compact chip`: `px-3 py-1.5`
- `button min height`: `44px`

## radii

- main surface: `rounded-3xl`
- secondary card: `rounded-[22px]`
- chip/badge: `rounded-full`
- action sheet: `rounded-t-[28px]`

## shadows

على الموبايل نقلل الظلال الثقيلة:

- بطاقة أساسية: `shadow-sm` أو `shadow-[0_12px_32px_-24px_rgba(...)]`
- surfaces الكبيرة فقط تأخذ shadow أوضح

---

## 5) Header mobile version

المكوّن الحالي:

- [C:\xampp\htdocs\erp\resources\js\Components\AppTopbar.vue](C:\xampp\htdocs\erp\resources\js\Components\AppTopbar.vue)

## ما الذي يبقى

- نفس البنية العامة
- زر menu
- الإشعارات
- الملف الشخصي
- زر الخروج
- اسم الشركة / الشعار

## ما الذي يتغير على الموبايل

### layout

- صف واحد أساسي بارتفاع `64px`
- لا يظهر كل شيء بنفس الوزن
- الترتيب من اليمين:
  - hamburger
  - brand label المختصر
  - notification
  - profile trigger
  - logout compact

### تحسينات سلوكية

- الإشعارات يجب أن تكون واضحة كبادج + tap target كبير
- profile menu يفتح bottom sheet أو popover أوضح على الموبايل
- brand title لا يأخذ مساحة كبيرة جدًا
- التاريخ لا يظهر دائمًا داخل الهيدر على الموبايل، ويمكن نقله داخل الصفحة أو إخفاؤه في أحجام أصغر

### Tailwind suggestion

- `h-16 px-4`
- `gap-2`
- `rounded-[22px]`
- `backdrop-blur-xl`
- `sticky top-0 z-30`

---

## 6) Mobile navigation drawer

المكوّن الحالي:

- [C:\xampp\htdocs\erp\resources\js\Components\AppSidebar.vue](C:\xampp\htdocs\erp\resources\js\Components\AppSidebar.vue)
- [C:\xampp\htdocs\erp\resources\js\constants\navigation.js](C:\xampp\htdocs\erp\resources\js\constants\navigation.js)

## المشكلة الحالية

- القائمة طويلة
- كل العناصر متساوية بصريًا
- لا يوجد grouping واضح
- drawer مفتوح ككتلة طويلة بدل تقسيم منطقي

## الشكل المقترح

### السلوك

- drawer من اليمين إلى اليسار
- overlay مع blur خفيف
- header صغير داخل الـ drawer
- body scrollable
- footer صغير للحساب أو الإعدادات

### تقسيم المجموعات

#### Main

- لوحة التحكم

#### Sales

- العملاء
- عروض الأسعار
- العقود

#### Projects

- المشاريع
- طلبات التغيير
- ملفات الدراسة

#### Finance

- المطالبات
- الفواتير
- الإيصالات
- حسابات الشركة

#### Settings / Other

- الأقسام
- الحساب الشخصي

### شكل العنصر

- أيقونة + label
- badge صغير للحالة إن لزم
- active item واضح بلون `teal`
- الوصف لا يظهر كاملًا على الموبايل، فقط الاسم

### سلوك nested sections

- accordion بسيط
- عنوان المجموعة sticky داخل القائمة إذا لزم

---

## 7) Dashboard mobile layout

الصفحة الحالية:

- [C:\xampp\htdocs\erp\resources\js\Pages\Dashboard.vue](C:\xampp\htdocs\erp\resources\js\Pages\Dashboard.vue)

## التعديل المقترح

### Hero / period block

بدل بطاقة كبيرة تستهلك طولًا ضخمًا:

- top summary card بارتفاع أقل
- period switch chips أفقية وقابلة للتمرير
- quick actions 2-column compact grid

### KPI grid

بدل stacking طويل:

- `grid-cols-2`
- gap صغير
- كل KPI card تحتوي:
  - icon
  - label
  - value
  - micro context

### KPI order

1. المحصل
2. المتبقي
3. التكاليف
4. الربح / الخسارة
5. المشاريع النشطة
6. المشاريع المتأخرة
7. المشاريع القريبة من التسليم
8. القيمة التعاقدية

### charts

- كل chart داخل card مستقل
- عرض chart الواحد على الموبايل كـ horizontally scrollable card إذا كان dense
- بعض charts تتحول إلى:
  - compact bars
  - segmented summary
  - smaller legends

### annotations داخل Figma

لكل dashboard block:

- what changed
- why
- current component mapping
- recommended Tailwind spacing

---

## 8) Mobile list/card pattern

المكوّنات الحالية ذات الصلة:

- [C:\xampp\htdocs\erp\resources\js\Components\ui\DataTableShell.vue](C:\xampp\htdocs\erp\resources\js\Components\ui\DataTableShell.vue)
- [C:\xampp\htdocs\erp\resources\js\Components\ui\FilterToolbar.vue](C:\xampp\htdocs\erp\resources\js\Components\ui\FilterToolbar.vue)

## قاعدة عامة

على الموبايل:

- لا نعرض كل أعمدة الجدول
- لا نكرر كل التفاصيل داخل البطاقة
- نعرض:
  - الهوية
  - الحالة
  - أهم رقم أو رقمين
  - الإجراء الأساسي
  - secondary actions في menu / sheet

## card shell pattern

### الجزء العلوي

- title
- subtitle صغيرة
- badge
- icon / avatar / image

### الوسط

- 2 إلى 4 data points فقط
- تنسيق grid أو stacked mini rows

### الأسفل

- primary CTA: `عرض`
- secondary: `تعديل`
- باقي الأفعال في overflow menu

---

## 9) Projects mobile cards

الصفحة الحالية:

- [C:\xampp\htdocs\erp\resources\js\Pages\Projects\Index.vue](C:\xampp\htdocs\erp\resources\js\Pages\Projects\Index.vue)

## ما يجب عرضه

- اسم المشروع
- اسم العميل
- status badge
- progress bar
- contractual value أو price إذا مناسب
- collected / remaining
- تاريخ مهم واحد أو اثنان
- quick actions

## pattern مقترح

### card top

- project image/logo إن وجد
- project name
- client name
- status badge

### middle

- 2-column mini stats:
  - التقدم
  - القيمة
  - المحصل
  - المتبقي

### bottom

- زر `عرض`
- زر `إرسال طلب تعديل` في portal
- كبسولة صغيرة للتاريخ المتوقع أو المتأخر

## سلوك التفاصيل

- secondary data لا تعرض داخل card
- تنتقل إلى صفحة `Projects/Show`

---

## 10) Clients mobile cards

الصفحة الحالية:

- [C:\xampp\htdocs\erp\resources\js\Pages\Clients\Index.vue](C:\xampp\htdocs\erp\resources\js\Pages\Clients\Index.vue)

## ما يجب عرضه

- اسم العميل
- الشركة
- contact snippet
- عدد المشاريع
- summary مالي إن كان المستخدم داخليًا
- زر `عرض الملف`

## pattern

- avatar/logo
- title + subtitle
- row صغير للمشاريع
- action واضح

على portal لا توجد قائمة عملاء، لذلك هذا pattern للإدارة فقط.

---

## 11) Financial mobile cards

يشمل:

- المطالبات
- الفواتير
- الإيصالات
- حسابات الشركة

### الهدف

إظهار المال بوضوح شديد بدون تشويش.

## claims / invoices / receipts

### card layout

- document number
- project / client
- issue date / due date
- total
- paid
- due
- status badge

### style

- total value: `text-xl font-black`
- paid/due as colored mini blocks:
  - paid green
  - due amber
  - overdue rose

## Company accounts

الصفحات الحالية:

- [C:\xampp\htdocs\erp\resources\js\Pages\CompanyAccounts\Index.vue](C:\xampp\htdocs\erp\resources\js\Pages\CompanyAccounts\Index.vue)
- [C:\xampp\htdocs\erp\resources\js\Pages\CompanyAccounts\Show.vue](C:\xampp\htdocs\erp\resources\js\Pages\CompanyAccounts\Show.vue)

### card content

- account name
- account type
- currency
- current balance
- opening balance
- incoming / outgoing summary
- status badge

### show page mobile

- hero financial block
- collapsible filters
- cards for transactions instead of full table on smallest widths

---

## 12) Change Requests mobile workflow

الصفحات الحالية:

- [C:\xampp\htdocs\erp\resources\js\Pages\ChangeRequests\Index.vue](C:\xampp\htdocs\erp\resources\js\Pages\ChangeRequests\Index.vue)
- [C:\xampp\htdocs\erp\resources\js\Pages\ChangeRequests\Show.vue](C:\xampp\htdocs\erp\resources\js\Pages\ChangeRequests\Show.vue)
- [C:\xampp\htdocs\erp\resources\js\Pages\ChangeRequests\Partials\ChangeRequestConversation.vue](C:\xampp\htdocs\erp\resources\js\Pages\ChangeRequests\Partials\ChangeRequestConversation.vue)

## List card

يظهر:

- request title
- project
- client
- status
- progress
- last message summary
- attachments indicator
- date

## show screen

### header area

- title
- CR number
- status badge
- progress ring أو horizontal progress

### action bar

للإدارة:

- approve
- reject
- start work
- update progress
- reply

للعميل:

- reply
- upload attachment

### conversation pattern

محادثة تشبه chat لكن بطابع business:

- bubbles أو stacked thread cards
- message type chip:
  - general
  - requirements request
  - attachments request
  - client reply
- attachment preview card صغير

### bottom composer

- sticky composer card
- attachment picker واضح
- primary send button

---

## 13) Client portal mobile pattern

الصفحات التي تتأثر غالبًا:

- `dashboard` عندما يكون `role = client`
- [C:\xampp\htdocs\erp\resources\js\Pages\Projects\Show.vue](C:\xampp\htdocs\erp\resources\js\Pages\Projects\Show.vue)
- study files
- claims / invoices / CRs المرتبطة به

## مبادئ portal

- واجهة أبسط من الإدارة
- ثقة ووضوح
- لا metrics داخلية
- CTAs مباشرة

## home / portal summary

- projects
- active projects
- recent documents
- upcoming dues
- notifications

## project detail

### sections

1. overview
2. stages progress
3. financial summary
4. claims / invoices
5. study files
6. change requests

### allowed data only

- contractual value
- claims total
- invoices total
- collected
- remaining
- project progress
- study files
- CRs

### hidden data

- cost
- profit
- admin notes
- company account data

---

## 14) Project study files mobile

الصفحات الحالية:

- [C:\xampp\htdocs\erp\resources\js\Pages\Projects\StudyFiles\Create.vue](C:\xampp\htdocs\erp\resources\js\Pages\Projects\StudyFiles\Create.vue)
- [C:\xampp\htdocs\erp\resources\js\Pages\Projects\StudyFiles\Viewer.vue](C:\xampp\htdocs\erp\resources\js\Pages\Projects\StudyFiles\Viewer.vue)

## file cards

تعرض:

- file name
- type
- visibility
- last activity
- view CTA

### عدم إبراز download

- `عرض` هو الـ CTA الأساسي
- لا يوجد download button بارز

## secure viewer mobile

### layout

- top warning/security note compact
- file meta chips
- viewer area fullscreen-friendly
- watermark visible لكن لا يغطي القراءة

### PDF

- page area أبيض نظيف
- toolbar hidden
- surrounding shell داكن
- pagination واضحة إذا احتجنا إضافتها في التصميم

---

## 15) Forms on mobile

الهدف:

تقسيم النماذج الطويلة إلى أقسام منطقية بدل column طويل مرهق.

## form pattern

### section structure

- title
- helper text
- form fields
- optional collapse للحقول المتقدمة

### field rules

- full width
- date/amount/currency rows يمكن أن تكون 2-col فقط على `sm`
- validation تحت الحقل مباشرة

### sticky actions

في النماذج الطويلة:

- sticky bottom bar
- primary save
- secondary cancel/back

### المطبق على

- contracts
- projects
- invoices
- quotations
- study files
- CR update forms

---

## 16) Actions and buttons

## القاعدة

- زر أساسي واحد فقط واضح
- لا صف طويل من الأزرار على الهاتف
- الأفعال الثانوية في:
  - icon menu
  - action sheet
  - overflow menu

## primary actions examples

- حفظ
- عرض
- إرسال
- اعتماد
- رفع ملف

## destructive actions

- delete
- cancel
- reject

تظهر في آخر القائمة وبألوان منفصلة.

---

## 17) Light / Dark mode examples

النسخة الحالية جاهزة بصريًا للاتجاهين، لكن في proposal يجب إظهار مثالين:

### Light

- surfaces فاتحة
- text `slate-900`
- borders `slate-200`

### Dark

- surfaces `slate-900 / slate-800`
- text `slate-50`
- status colors تبقى مشبعة وواضحة

### يجب التأكد من

- badges لا تصبح باهتة
- النصوص الثانوية لا تنخفض تحت contrast مناسب
- money values تبقى مقروءة بقوة

---

## 18) Accessibility

### قواعد أساسية

- minimum tap target: `44px`
- line height مريح للعربية
- money values ليست tiny
- icon buttons لها label واضح
- لا overcrowding بين الأزرار

### RTL

- alignment يبدأ من اليمين
- الترتيب البصري لا يبدو مجرد flip من LTR
- badges والأرقام تراعي `dir="ltr"` عند الحاجة للقيم المالية

---

## 19) Component mapping للمطورين

هذه أهم المكونات التي يجب أن تقود التنفيذ:

### Global shell

- [C:\xampp\htdocs\erp\resources\js\Layouts\AppShell.vue](C:\xampp\htdocs\erp\resources\js\Layouts\AppShell.vue)

### Header

- [C:\xampp\htdocs\erp\resources\js\Components\AppTopbar.vue](C:\xampp\htdocs\erp\resources\js\Components\AppTopbar.vue)

### Navigation

- [C:\xampp\htdocs\erp\resources\js\Components\AppSidebar.vue](C:\xampp\htdocs\erp\resources\js\Components\AppSidebar.vue)
- [C:\xampp\htdocs\erp\resources\js\constants\navigation.js](C:\xampp\htdocs\erp\resources\js\constants\navigation.js)

### Page title block

- [C:\xampp\htdocs\erp\resources\js\Components\PageHeader.vue](C:\xampp\htdocs\erp\resources\js\Components\PageHeader.vue)

### Table/list wrapper

- [C:\xampp\htdocs\erp\resources\js\Components\ui\DataTableShell.vue](C:\xampp\htdocs\erp\resources\js\Components\ui\DataTableShell.vue)

### Filters

- [C:\xampp\htdocs\erp\resources\js\Components\ui\FilterToolbar.vue](C:\xampp\htdocs\erp\resources\js\Components\ui\FilterToolbar.vue)

### KPI

- [C:\xampp\htdocs\erp\resources\js\Components\StatCard.vue](C:\xampp\htdocs\erp\resources\js\Components\Dashboard\KpiCard.vue)

### Statuses

- [C:\xampp\htdocs\erp\resources\js\Components\StatusBadge.vue](C:\xampp\htdocs\erp\resources\js\Components\StatusBadge.vue)

### Notifications

- [C:\xampp\htdocs\erp\resources\js\Components\Notifications\NotificationCenter.vue](C:\xampp\htdocs\erp\resources\js\Components\Notifications\NotificationCenter.vue)

### CSS tokens

- [C:\xampp\htdocs\erp\resources\css\app.css](C:\xampp\htdocs\erp\resources\css\app.css)

---

## 20) Tailwind-friendly implementation notes

### cards

- `rounded-3xl border border-slate-200 bg-white p-4 shadow-sm`

### mobile section

- `space-y-4`

### compact 2-col stats

- `grid grid-cols-2 gap-3`

### sticky action bar

- `sticky bottom-0 z-20 border-t border-slate-200 bg-white/95 backdrop-blur px-4 py-3`

### filter sheet

- `fixed inset-x-0 bottom-0 rounded-t-[28px] border border-slate-200 bg-white shadow-2xl`

### horizontally scrollable charts

- `overflow-x-auto snap-x snap-mandatory`

### list cards

- `space-y-3 md:hidden`

### desktop table preserved

- `hidden md:block`

---

## 21) ما الذي يجب رسمه أولًا داخل Figma عند فتح الحد

الأولوية التنفيذية:

1. `00 Overview`
2. `Header mobile`
3. `Navigation drawer`
4. `Dashboard mobile`
5. `Project card`
6. `Client card`
7. `Claims / invoices financial cards`
8. `CR thread mobile`
9. `Client portal project detail`
10. `Study file secure viewer`
11. `Form sections + sticky submit`
12. `Dark mode variants`

---

## 22) المطلوب كتابته كـ annotations داخل Figma

كل frame رئيسي يجب أن يحتوي annotation واضحة بصيغة:

- What changed
- Why it changed
- Affected component/page
- Mobile behavior
- Tailwind implementation hint

### مثال

- `Header spacing reduced and regrouped for 360px widths`
- `Affects: AppTopbar.vue`
- `Behavior: keep brand text compact, keep bell always visible, move date out of mobile header`
- `Tailwind: h-16 px-4 gap-2 sm:gap-3`

---

## 23) خلاصة تنفيذية

هذا الـ spec يوجه redesign للموبايل فقط، مع الحفاظ على:

- الهوية الحالية
- هيكل الواجهة
- الصلاحيات
- المنطق الحالي للمشروع

وهو جاهز للتحويل إلى ملف Figma الحالي:

- [ERP Mobile UX Proposal - Arabic RTL](https://www.figma.com/design/DrU9zF4z19vvNTm6PqoRuz)

بمجرد توفر عدد كافٍ من Figma MCP tool calls.

