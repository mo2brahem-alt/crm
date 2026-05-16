<header class="header">
    <div class="brand-panel">
        @php($logoSource = $company['logo_data_uri'] ?? (! empty($company['logo']) ? asset($company['logo']) : null))

        @if ($logoSource)
            <div class="brand-mark">
                <img src="{{ $logoSource }}" alt="{{ $company['name'] }}" class="brand-logo">
            </div>
        @endif

        <div class="brand-copy">
            <h1 class="title">عرض سعر</h1>
            <p class="subtitle">
                <span class="company-name">{{ $company['name'] }}</span>
                {{ $company['tagline'] }}<br>
                {{ $company['address'] }}
            </p>
        </div>
    </div>

    <div class="document-meta">
        <p class="label">رقم العرض</p>
        <p class="value">{{ $quotation['quotation_number'] }}</p>
        <p class="subtitle">
            الإصدار: {{ $quotation['issue_date'] ? \Carbon\Carbon::parse($quotation['issue_date'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
            الصلاحية: {{ $quotation['valid_until'] ? \Carbon\Carbon::parse($quotation['valid_until'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
            الحالة: {{ $quotation['status_label'] }}
        </p>
    </div>
</header>

<section class="grid grid-2">
    <div class="card">
        <p class="label">بيانات العميل</p>
        <p class="value">{{ $quotation['client']['name'] }}</p>
        <p class="subtitle">
            {{ $quotation['client']['company_name'] ?: 'بدون اسم شركة' }}<br>
            {{ $quotation['client']['phone'] ?: 'لا يوجد هاتف' }}<br>
            {{ $quotation['client']['email'] ?: 'لا يوجد بريد' }}
        </p>
    </div>

    <div class="card">
        <p class="label">بيانات العرض</p>
        <p class="value">{{ $quotation['title'] }}</p>
        <p class="subtitle">
            المشروع: {{ $quotation['project']['name'] ?: 'بدون مشروع مرتبط' }}<br>
            العملة: {{ $quotation['currency_label'] }}<br>
            مدة التنفيذ: {{ $quotation['execution_period'] ?: 'غير محددة' }}
        </p>
    </div>
</section>

@if ($quotation['description'])
    <section class="card">
        <p class="label">الوصف</p>
        <p class="subtitle" style="white-space: pre-line;">{{ $quotation['description'] }}</p>
    </section>
@endif

@if ($quotation['contracts'])
    <section class="card">
        <p class="label">العقود المشتقة</p>
        <p class="subtitle">
            @foreach ($quotation['contracts'] as $contract)
                {{ $contract['contract_number'] }} - {{ $contract['status_label'] }}@if (! $loop->last)<br>@endif
            @endforeach
        </p>
    </section>
@endif

<table>
    <thead>
        <tr>
            <th>البند</th>
            <th>الوصف</th>
            <th>الكمية</th>
            <th>سعر الوحدة</th>
            <th>الإجمالي</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($quotation['items'] as $item)
            <tr>
                <td>{{ $item['item_name'] }}</td>
                <td>{{ $item['description'] ?: '-' }}</td>
                <td>{{ number_format($item['quantity'], 2) }}</td>
                <td>{{ number_format($item['unit_price'], 2) }} {{ $quotation['currency_label'] }}</td>
                <td>{{ number_format($item['total'], 2) }} {{ $quotation['currency_label'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<section class="grid grid-2">
    <div class="card">
        <p class="label">الشروط والأحكام</p>
        <p class="subtitle" style="white-space: pre-line;">{{ $quotation['terms'] ?: 'لا توجد شروط إضافية.' }}</p>
    </div>

    <div class="card">
        <p class="label">الملخص المالي</p>
        <p class="subtitle">
            المجموع الفرعي: {{ number_format($quotation['subtotal'], 2) }} {{ $quotation['currency_label'] }}<br>
            الخصم: {{ number_format($quotation['discount'], 2) }} {{ $quotation['currency_label'] }}<br>
            الضريبة: {{ number_format($quotation['tax'], 2) }} {{ $quotation['currency_label'] }}<br>
            الإجمالي: {{ number_format($quotation['total'], 2) }} {{ $quotation['currency_label'] }}
        </p>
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
