@extends('print.layout')

@section('content')
    <header class="header">
        <div class="brand-panel">
            @if (! empty($company['logo']))
                <div class="brand-mark">
                    <img src="{{ asset($company['logo']) }}" alt="{{ $company['name'] }}" class="brand-logo">
                </div>
            @endif

            <div class="brand-copy">
                <h1 class="title">مطالبة</h1>
                <p class="subtitle">
                    <span class="company-name">{{ $company['name'] }}</span>
                    {{ $company['tagline'] }}<br>
                    {{ $company['address'] }}
                </p>
            </div>
        </div>

        <div class="document-meta">
            <p class="label">رقم المطالبة</p>
            <p class="value">{{ $claim['claim_number'] }}</p>
            <p class="subtitle">
                الإصدار: {{ $claim['issue_date'] ? \Carbon\Carbon::parse($claim['issue_date'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
                الاستحقاق: {{ $claim['due_date'] ? \Carbon\Carbon::parse($claim['due_date'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
                الحالة: {{ $claim['status_label'] }}
            </p>
        </div>
    </header>

    <section class="grid grid-2">
        <div class="card">
            <p class="label">بيانات العميل</p>
            <p class="value">{{ $claim['client']['name'] }}</p>
            <p class="subtitle">
                {{ $claim['client']['company_name'] ?: 'بدون اسم شركة' }}<br>
                {{ $claim['client']['phone'] ?: 'لا يوجد هاتف' }}<br>
                {{ $claim['client']['email'] ?: 'لا يوجد بريد' }}
            </p>
        </div>

        <div class="card">
            <p class="label">مرجع المطالبة</p>
            <p class="value">{{ $claim['title'] }}</p>
            <p class="subtitle">
                المشروع: {{ $claim['project']['name'] ?: 'بدون مشروع' }}<br>
                @if ($claim['quotation'])
                    عرض السعر: {{ $claim['quotation']['quotation_number'] }}<br>
                @endif
                @if ($claim['contract'])
                    العقد: {{ $claim['contract']['contract_number'] }}<br>
                @endif
                @if ($claim['contract_payment_schedule'])
                    دفعة العقد: {{ $claim['contract_payment_schedule']['title'] }}
                @endif
            </p>
        </div>
    </section>

    @if ($claim['company_account'])
        <section class="card" style="margin-bottom: 20px;">
            <p class="label">بيانات التحويل والسداد</p>
            <p class="value">{{ $claim['company_account']['name'] }}</p>
            <p class="subtitle">
                النوع: {{ $claim['company_account']['account_type_label'] }}<br>
                المستفيد: {{ $claim['company_account']['beneficiary_name'] }}<br>
                @if ($claim['company_account']['bank_name'])
                    الجهة: {{ $claim['company_account']['bank_name'] }}<br>
                @endif
                @if ($claim['company_account']['account_number'])
                    رقم الحساب: {{ $claim['company_account']['account_number'] }}<br>
                @endif
                @if ($claim['company_account']['iban'])
                    IBAN: {{ $claim['company_account']['iban'] }}<br>
                @endif
                العملة: {{ $claim['company_account']['currency_label'] }}
                @if ($claim['company_account']['notes'])
                    <br>ملاحظة السداد: {{ $claim['company_account']['notes'] }}
                @endif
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
            @foreach ($claim['items'] as $item)
                <tr>
                    <td>{{ $item['item_name'] }}</td>
                    <td>{{ $item['description'] ?: '-' }}</td>
                    <td>{{ number_format($item['quantity'], 2) }}</td>
                    <td>{{ number_format($item['unit_price'], 2) }} {{ $claim['currency_label'] }}</td>
                    <td>{{ number_format($item['total'], 2) }} {{ $claim['currency_label'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="grid grid-2">
        <div class="card">
            <p class="label">ملاحظات</p>
            <p class="subtitle" style="white-space: pre-line;">{{ $claim['notes'] ?: 'لا توجد ملاحظات إضافية.' }}</p>
        </div>

        <div class="card">
            <p class="label">الملخص المالي</p>
            <p class="subtitle">
                المجموع الفرعي: {{ number_format($claim['subtotal'], 2) }} {{ $claim['currency_label'] }}<br>
                الخصم: {{ number_format($claim['discount'], 2) }} {{ $claim['currency_label'] }}<br>
                الضريبة: {{ number_format($claim['tax'], 2) }} {{ $claim['currency_label'] }}<br>
                الإجمالي: {{ number_format($claim['total'], 2) }} {{ $claim['currency_label'] }}<br>
                المحصل: {{ number_format($claim['paid_amount'], 2) }} {{ $claim['currency_label'] }}<br>
                المتبقي: {{ number_format($claim['remaining_amount'], 2) }} {{ $claim['currency_label'] }}
            </p>
        </div>
    </section>

    <div class="footer">
        <div class="signature">
            <p class="label">توقيع المستلم</p>
        </div>
        <div class="signature">
            <p class="label">اعتماد الشركة</p>
        </div>
    </div>
@endsection
