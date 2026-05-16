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
                <h1 class="title">فاتورة</h1>
                <p class="subtitle">
                    <span class="company-name">{{ $company['name'] }}</span>
                    {{ $company['tagline'] }}<br>
                    {{ $company['address'] }}
                </p>
            </div>
        </div>

        <div class="document-meta">
            <p class="label">رقم الفاتورة</p>
            <p class="value">{{ $invoice['invoice_number'] }}</p>
            <p class="subtitle">
                الإصدار: {{ $invoice['issue_date'] ? \Carbon\Carbon::parse($invoice['issue_date'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
                الاستحقاق: {{ $invoice['due_date'] ? \Carbon\Carbon::parse($invoice['due_date'])->translatedFormat('d F Y') : 'غير محدد' }}<br>
                الحالة: {{ $invoice['status_label'] }}
            </p>
        </div>
    </header>

    <section class="grid grid-2">
        <div class="card">
            <p class="label">بيانات العميل</p>
            <p class="value">{{ $invoice['client']['name'] }}</p>
            <p class="subtitle">
                {{ $invoice['client']['company_name'] ?: 'بدون اسم شركة' }}<br>
                {{ $invoice['client']['phone'] ?: 'لا يوجد هاتف' }}<br>
                {{ $invoice['client']['email'] ?: 'لا يوجد بريد' }}
            </p>
        </div>

        <div class="card">
            <p class="label">مرجع الفاتورة</p>
            <p class="value">{{ $invoice['title'] }}</p>
            <p class="subtitle">
                المشروع: {{ $invoice['project']['name'] ?: 'بدون مشروع' }}<br>
                @if ($invoice['quotation'])
                    عرض السعر: {{ $invoice['quotation']['quotation_number'] }}<br>
                @endif
                @if ($invoice['contract'])
                    العقد: {{ $invoice['contract']['contract_number'] }}<br>
                @endif
                @if ($invoice['contract_payment_schedule'])
                    دفعة العقد: {{ $invoice['contract_payment_schedule']['title'] }}
                @endif
            </p>
        </div>
    </section>

    @if ($invoice['company_account'])
        <section class="card" style="margin-bottom: 20px;">
            <p class="label">بيانات التحويل والسداد</p>
            <p class="value">{{ $invoice['company_account']['name'] }}</p>
            <p class="subtitle">
                النوع: {{ $invoice['company_account']['account_type_label'] }}<br>
                المستفيد: {{ $invoice['company_account']['beneficiary_name'] }}<br>
                @if ($invoice['company_account']['bank_name'])
                    الجهة: {{ $invoice['company_account']['bank_name'] }}<br>
                @endif
                @if ($invoice['company_account']['account_number'])
                    رقم الحساب: {{ $invoice['company_account']['account_number'] }}<br>
                @endif
                @if ($invoice['company_account']['iban'])
                    IBAN: {{ $invoice['company_account']['iban'] }}<br>
                @endif
                العملة: {{ $invoice['company_account']['currency_label'] }}
                @if ($invoice['company_account']['notes'])
                    <br>ملاحظة السداد: {{ $invoice['company_account']['notes'] }}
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
            @foreach ($invoice['items'] as $item)
                <tr>
                    <td>{{ $item['item_name'] }}</td>
                    <td>{{ $item['description'] ?: '-' }}</td>
                    <td>{{ number_format($item['quantity'], 2) }}</td>
                    <td>{{ number_format($item['unit_price'], 2) }} {{ $invoice['currency_label'] }}</td>
                    <td>{{ number_format($item['total'], 2) }} {{ $invoice['currency_label'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="grid grid-2">
        <div class="card">
            <p class="label">ملاحظات</p>
            <p class="subtitle" style="white-space: pre-line;">{{ $invoice['notes'] ?: 'لا توجد ملاحظات إضافية.' }}</p>
        </div>

        <div class="card">
            <p class="label">الملخص المالي</p>
            <p class="subtitle">
                المجموع الفرعي: {{ number_format($invoice['subtotal'], 2) }} {{ $invoice['currency_label'] }}<br>
                الخصم: {{ number_format($invoice['discount'], 2) }} {{ $invoice['currency_label'] }}<br>
                الضريبة: {{ number_format($invoice['tax'], 2) }} {{ $invoice['currency_label'] }}<br>
                الإجمالي: {{ number_format($invoice['total'], 2) }} {{ $invoice['currency_label'] }}<br>
                المدفوع: {{ number_format($invoice['paid_amount'], 2) }} {{ $invoice['currency_label'] }}<br>
                المتبقي: {{ number_format($invoice['due_amount'], 2) }} {{ $invoice['currency_label'] }}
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
