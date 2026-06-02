<header class="header">
    <div class="brand-panel">
        @php($logoSource = $company['logo_data_uri'] ?? (! empty($company['logo']) ? asset($company['logo']) : null))

        @if ($logoSource)
            <div class="brand-mark">
                <img src="{{ $logoSource }}" alt="{{ $company['name'] }}" class="brand-logo">
            </div>
        @endif

        <div class="brand-copy">
            <h1 class="title">عقد</h1>
            <p class="subtitle">
                <span class="company-name">{{ $company['name'] }}</span>
                {{ $company['tagline'] }}<br>
                {{ $company['address'] }}
            </p>
        </div>
    </div>

    <div class="document-meta">
        <p class="label">رقم العقد</p>
        <p class="value">{{ $contract['contract_number'] }}</p>
        <p class="subtitle">
            تاريخ العقد: {{ $contract['contract_date'] ? \Carbon\Carbon::parse($contract['contract_date'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
            البداية: {{ $contract['start_date'] ? \Carbon\Carbon::parse($contract['start_date'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
            الحالة: {{ $contract['status_label'] }}
        </p>
    </div>
</header>

<section class="grid grid-2">
    <div class="card">
        <p class="label">بيانات العميل</p>
        <p class="value">{{ $contract['client']['name'] }}</p>
        <p class="subtitle">
            {{ $contract['client']['company_name'] ?: 'بدون اسم شركة' }}<br>
            {{ $contract['client']['phone'] ?: 'لا يوجد هاتف' }}<br>
            {{ $contract['client']['email'] ?: 'لا يوجد بريد' }}
        </p>
    </div>

    <div class="card">
        <p class="label">عرض السعر المرتبط</p>
        <p class="value">{{ $contract['quotation']['quotation_number'] ?? 'غير محدد' }}</p>
        <p class="subtitle">
            {{ $contract['quotation']['title'] ?? 'بدون عنوان' }}<br>
            الإجمالي: {{ number_format($contract['quotation']['total'] ?? 0, 2) }} {{ $contract['quotation']['currency_label'] ?? $contract['currency_label'] }}<br>
            العملة: {{ $contract['currency_label'] }}<br>
            حالة العرض: {{ $contract['quotation']['status_label'] ?? 'غير محدد' }}
        </p>
    </div>
</section>

@if ($contract['description'])
    <section class="card">
        <p class="label">وصف العقد</p>
        <p class="subtitle" style="white-space: pre-line;">{{ $contract['description'] }}</p>
    </section>
@endif

<table>
    <thead>
        <tr>
            <th>الدفعة</th>
            <th>النوع</th>
            <th>النسبة</th>
            <th>المبلغ</th>
            <th>الاستحقاق</th>
            <th>الحالة</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($contract['payment_schedules'] as $schedule)
            <tr>
                <td>{{ $schedule['title'] }}</td>
                <td>{{ $schedule['payment_type_label'] }}</td>
                <td>{{ $schedule['percentage'] !== null ? number_format($schedule['percentage'], 2).'%' : '-' }}</td>
                <td>{{ number_format($schedule['amount'], 2) }} {{ $contract['currency_label'] }}</td>
                <td>{{ $schedule['due_date'] ? \Carbon\Carbon::parse($schedule['due_date'])->translatedFormat('d F Y') : 'غير محدد' }}</td>
                <td>{{ $schedule['status_label'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<section class="grid grid-2">
    <div class="card">
        <p class="label">شروط الدفع</p>
        <p class="subtitle" style="white-space: pre-line;">{{ $contract['payment_terms'] ?: 'لا توجد شروط دفع إضافية.' }}</p>
    </div>

    <div class="card">
        <p class="label">الشروط والأحكام</p>
        <p class="subtitle" style="white-space: pre-line;">{{ $contract['terms'] ?: 'لا توجد شروط إضافية.' }}</p>
    </div>
</section>

<div class="footer">
    <div class="signature">
        <p class="label">توقيع العميل</p>
    </div>
    <div class="signature">
        <p class="label">اعتماد الشركة</p>
    </div>
</div>
