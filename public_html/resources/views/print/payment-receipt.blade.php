@extends('print.layout')

@section('content')
    <header class="header">
        <div>
            <h1 class="title">إيصال استلام</h1>
            <p class="subtitle">
                {{ $company['name'] }}<br>
                {{ $company['tagline'] }}<br>
                {{ $company['address'] }}
            </p>
        </div>

        <div>
            <p class="label">رقم الإيصال</p>
            <p class="value">{{ $receipt['receipt_number'] }}</p>
            <p class="subtitle">
                التاريخ: {{ \Carbon\Carbon::parse($receipt['receipt_date'])->translatedFormat('d F Y') }}<br>
                الهاتف: {{ $company['phone'] }}<br>
                البريد: {{ $company['email'] }}
            </p>
        </div>
    </header>

    <section class="grid grid-2">
        <div class="card">
            <p class="label">بيانات العميل</p>
            <p class="value">{{ $receipt['client']['name'] }}</p>
            <p class="subtitle">
                {{ $receipt['client']['company_name'] ?: 'بدون اسم شركة' }}<br>
                {{ $receipt['client']['phone'] ?: 'لا يوجد هاتف' }}<br>
                {{ $receipt['client']['email'] ?: 'لا يوجد بريد' }}
            </p>
        </div>

        <div class="card">
            <p class="label">بيانات المشروع</p>
            <p class="value">{{ $receipt['project']['name'] }}</p>
            <p class="subtitle">
                العملة: {{ $receipt['currency_label'] }}<br>
                الدفعة: {{ $receipt['payment']['title'] }}<br>
                المرحلة: {{ $receipt['payment']['stage_name'] ?: 'غير مرتبطة بمرحلة' }}<br>
                طريقة الدفع: {{ $receipt['payment_method_label'] }}
            </p>
        </div>
    </section>

    @if ($receipt['company_account'])
        <section class="card" style="margin-bottom: 20px;">
            <p class="label">الحساب المستلم عليه</p>
            <p class="value">{{ $receipt['company_account']['name'] }}</p>
            <p class="subtitle">
                النوع: {{ $receipt['company_account']['account_type_label'] }}<br>
                المستفيد: {{ $receipt['company_account']['beneficiary_name'] }}<br>
                @if ($receipt['company_account']['bank_name'])
                    الجهة: {{ $receipt['company_account']['bank_name'] }}<br>
                @endif
                @if ($receipt['company_account']['account_number'])
                    رقم الحساب: {{ $receipt['company_account']['account_number'] }}<br>
                @endif
                @if ($receipt['company_account']['iban'])
                    IBAN: {{ $receipt['company_account']['iban'] }}<br>
                @endif
                العملة: {{ $receipt['company_account']['currency_label'] }}
                @if ($receipt['company_account']['notes'])
                    <br>ملاحظات السداد: {{ $receipt['company_account']['notes'] }}
                @endif
            </p>
        </section>
    @endif

    <table>
        <thead>
            <tr>
                <th>الوصف</th>
                <th>القيمة</th>
                <th>ملاحظات</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>المبلغ المستلم</td>
                <td>{{ number_format($receipt['amount_received'], 2) }} {{ $receipt['currency_label'] }}</td>
                <td>{{ $receipt['received_by'] ?: '—' }}</td>
            </tr>
            <tr>
                <td>الدفعة / المرجع</td>
                <td>{{ number_format($receipt['payment']['amount'], 2) }} {{ $receipt['currency_label'] }}</td>
                <td>
                    {{ $receipt['payment']['title'] ?: 'بدون عنوان دفعة' }}
                    @if ($receipt['reference_number'])
                        <br>مرجع التحويل: {{ $receipt['reference_number'] }}
                    @endif
                    @if ($receipt['claim'])
                        <br>المطالبة: {{ $receipt['claim']['claim_number'] }}
                    @endif
                    @if ($receipt['invoice'])
                        <br>الفاتورة: {{ $receipt['invoice']['invoice_number'] }}
                    @endif
                    @if ($receipt['notes'])
                        <br>{{ $receipt['notes'] }}
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <div class="signature">
            <p class="label">توقيع المستلم</p>
        </div>
        <div class="signature">
            <p class="label">الختم أو توقيع الشركة</p>
        </div>
    </div>
@endsection
