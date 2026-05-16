<?php

return [
    'company' => [
        'name' => 'infinity-4tech للحلول الذكية',
        'tagline' => 'Smart Solutions',
        'logo' => 'branding/infinity-4tech-logo.png',
        'phone' => '+20 100 000 0000',
        'email' => 'info@erp.local',
        'address' => 'القاهرة، مصر',
    ],

    'project_types' => [
        'website' => 'موقع إلكتروني',
        'mobile_app' => 'تطبيق موبايل',
        'system' => 'نظام داخلي',
        'store' => 'متجر إلكتروني',
        'other' => 'أخرى',
    ],

    'project_currencies' => [
        'EGP' => 'جنيه مصري',
        'USD' => 'دولار أمريكي',
        'SAR' => 'ريال سعودي',
    ],

    'project_statuses' => [
        'draft' => 'مسودة',
        'new' => 'جديد',
        'in_progress' => 'جاري التنفيذ',
        'on_hold' => 'متوقف',
        'completed' => 'مكتمل',
        'delivered' => 'تم التسليم',
        'closed' => 'مغلق',
        'cancelled' => 'ملغي',
    ],

    'change_request_request_types' => [
        'feature_addition' => 'إضافة ميزة',
        'modification' => 'تعديل',
        'bug_fix' => 'إصلاح',
        'support' => 'دعم',
        'post_delivery_development' => 'تطوير لاحق',
        'other' => 'أخرى',
    ],

    'change_request_requested_by' => [
        'client' => 'العميل',
        'internal' => 'داخلي',
        'management' => 'الإدارة',
    ],

    'change_request_execution_contexts' => [
        'during_execution' => 'أثناء التنفيذ',
        'after_delivery' => 'بعد التسليم',
        'after_closure' => 'بعد الإغلاق',
    ],

    'change_request_statuses' => [
        'draft' => 'مسودة',
        'new' => 'جديد',
        'under_review' => 'قيد الدراسة',
        'awaiting_pricing' => 'بانتظار التسعير',
        'priced' => 'تم التسعير',
        'sent' => 'تم الإرسال',
        'approved' => 'معتمد',
        'rejected' => 'مرفوض',
        'in_progress' => 'قيد التنفيذ',
        'completed' => 'مكتمل',
        'invoiced' => 'مفوتر',
        'closed' => 'مغلق',
        'cancelled' => 'ملغي',
    ],

    'change_request_attachment_categories' => [
        'request' => 'مستند الطلب',
        'pricing' => 'التسعير',
        'approval' => 'الاعتماد',
        'delivery' => 'التسليم',
        'financial' => 'مالي',
        'other' => 'أخرى',
    ],

    'change_request_message_types' => [
        'general' => 'رسالة متابعة',
        'requirements_request' => 'طلب متطلبات',
        'attachments_request' => 'طلب مرفقات',
        'client_reply' => 'رد العميل',
    ],

    'stage_statuses' => [
        'not_started' => 'لم تبدأ',
        'in_progress' => 'قيد التنفيذ',
        'completed' => 'مكتملة',
        'delayed' => 'متأخرة',
        'cancelled' => 'ملغاة',
    ],

    'attachment_categories' => [
        'contract' => 'عقد',
        'design' => 'تصميم',
        'client_files' => 'ملفات العميل',
        'financial' => 'ملفات مالية',
        'delivery' => 'ملفات التسليم',
        'other' => 'أخرى',
    ],

    'project_study_file_visibility_types' => [
        'internal' => 'داخلي فقط',
        'client_portal' => 'متاح لبوابة العميل',
    ],

    'payment_types' => [
        'advance' => 'مقدمة',
        'milestone' => 'دفعة مرحلة',
        'final' => 'دفعة نهائية',
        'other' => 'أخرى',
    ],

    'contract_statuses' => [
        'draft' => 'مسودة',
        'pending_approval' => 'بانتظار الاعتماد',
        'approved' => 'تم الاعتماد',
        'active' => 'فعال',
        'completed' => 'منتهي',
        'cancelled' => 'ملغي',
    ],

    'contract_payment_types' => [
        'advance' => 'دفعة مقدمة',
        'milestone' => 'دفعة مرحلة',
        'final' => 'دفعة نهائية',
        'other' => 'دفعة أخرى',
    ],

    'contract_payment_schedule_statuses' => [
        'draft' => 'مسودة',
        'ready' => 'جاهزة',
        'claimed' => 'تمت المطالبة',
        'invoiced' => 'تمت الفوترة',
        'completed' => 'مكتملة',
        'cancelled' => 'ملغاة',
    ],

    'payment_statuses' => [
        'not_due' => 'غير مستحقة',
        'due' => 'مستحقة',
        'partially_paid' => 'مدفوعة جزئيًا',
        'paid' => 'مدفوعة',
        'overdue' => 'متأخرة',
        'cancelled' => 'ملغاة',
    ],

    'payment_methods' => [
        'cash' => 'نقدي',
        'bank_transfer' => 'تحويل',
        'card' => 'بطاقة',
        'other' => 'أخرى',
    ],

    'company_account_types' => [
        'bank' => 'حساب بنكي',
        'cash' => 'كاش',
        'wallet' => 'محفظة',
        'instant_payment' => 'إنستا باي / دفع فوري',
        'other' => 'أخرى',
    ],

    'company_account_statuses' => [
        'active' => 'نشط',
        'suspended' => 'موقوف',
        'closed' => 'مغلق',
    ],

    'company_account_transaction_types' => [
        'opening_balance' => 'رصيد افتتاحي',
        'customer_collection' => 'تحصيل عميل',
        'refund' => 'رد مبلغ',
        'manual_adjustment' => 'تسوية يدوية',
        'transfer_in' => 'تحويل وارد',
        'transfer_out' => 'تحويل صادر',
        'other' => 'أخرى',
    ],

    'company_account_transaction_directions' => [
        'in' => 'داخل',
        'out' => 'خارج',
    ],

    'quotation_statuses' => [
        'draft' => 'مسودة',
        'sent' => 'تم الإرسال',
        'accepted' => 'مقبول',
        'rejected' => 'مرفوض',
        'expired' => 'منتهي',
    ],

    'invoice_statuses' => [
        'draft' => 'مسودة',
        'issued' => 'صادرة',
        'partially_paid' => 'مدفوعة جزئيًا',
        'paid' => 'مدفوعة',
        'overdue' => 'متأخرة',
        'cancelled' => 'ملغاة',
    ],

    'claim_statuses' => [
        'draft' => 'مسودة',
        'due' => 'مستحقة',
        'invoiced' => 'مفوترة',
        'partially_paid' => 'مدفوعة جزئيًا',
        'paid' => 'مدفوعة',
        'overdue' => 'متأخرة',
        'cancelled' => 'ملغاة',
    ],

    'roles' => [
        'admin' => 'مدير النظام',
        'staff' => 'موظف',
        'client' => 'عميل',
    ],
];
