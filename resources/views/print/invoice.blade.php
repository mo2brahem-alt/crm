@extends('print.layout')

@section('body_class', 'invoice-print-page')

@push('styles')
    <style>
        .invoice-print-page {
            --invoice-print-scale: 0.92;
        }

        .invoice-print-page .document {
            max-width: 860px;
        }

        .invoice-print-page .invoice-print-content {
            transform-origin: top right;
        }

        .invoice-print-page .header {
            gap: 14px;
            padding-bottom: 12px;
            border-bottom-width: 1px;
        }

        .invoice-print-page .brand-panel {
            gap: 10px;
            max-width: 60%;
        }

        .invoice-print-page .brand-mark {
            width: 62px;
            height: 62px;
            padding: 5px;
            border-radius: 16px;
        }

        .invoice-print-page .title {
            font-size: 22px;
        }

        .invoice-print-page .subtitle {
            margin-top: 4px;
            font-size: 12px;
            line-height: 1.45;
        }

        .invoice-print-page .company-name {
            margin-bottom: 2px;
            font-size: 15px;
        }

        .invoice-print-page .document-meta {
            min-width: 180px;
        }

        .invoice-print-page .grid {
            gap: 8px;
        }

        .invoice-print-page .card {
            margin-top: 10px;
            padding: 9px 11px;
            border-radius: 12px;
        }

        .invoice-print-page .label {
            font-size: 11px;
        }

        .invoice-print-page .value {
            margin-top: 4px;
            font-size: 14px;
        }

        .invoice-print-page table {
            table-layout: fixed;
            margin-top: 10px;
            font-size: 11px;
        }

        .invoice-print-page th,
        .invoice-print-page td {
            padding: 5px 6px;
            line-height: 1.3;
            word-break: break-word;
        }

        .invoice-print-page th:nth-child(1) {
            width: 22%;
        }

        .invoice-print-page th:nth-child(2) {
            width: 30%;
        }

        .invoice-print-page th:nth-child(3) {
            width: 12%;
        }

        .invoice-print-page th:nth-child(4),
        .invoice-print-page th:nth-child(5) {
            width: 18%;
        }

        .invoice-print-page .footer {
            margin-top: 10px;
            gap: 8px;
        }

        .invoice-print-page .signature {
            min-height: 54px;
            padding: 8px 10px;
            border-radius: 12px;
        }

        @page {
            size: A4 portrait;
            margin: 6mm;
        }

        @media print {
            html,
            body.invoice-print-page {
                width: 210mm;
                min-height: 297mm;
                background: #fff;
            }

            body.invoice-print-page {
                margin: 0 !important;
                padding: 0 !important;
                overflow: hidden;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            body.invoice-print-page .document {
                width: 198mm;
                max-width: 198mm;
                margin: 0 auto;
                overflow: hidden;
            }

            body.invoice-print-page .invoice-print-content {
                zoom: var(--invoice-print-scale);
                break-after: avoid;
                page-break-after: avoid;
            }

            body.invoice-print-page .header,
            body.invoice-print-page .card,
            body.invoice-print-page table,
            body.invoice-print-page tr,
            body.invoice-print-page .footer {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
@endpush

@section('content')
    <div class="invoice-print-content">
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
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const pxPerMillimeter = 96 / 25.4;
            const maxPrintableWidth = 198 * pxPerMillimeter;
            const maxPrintableHeight = 285 * pxPerMillimeter;

            const fitInvoiceToA4 = () => {
                const body = document.body;
                const content = document.querySelector('.invoice-print-content');

                if (!body || !content) {
                    return;
                }

                body.style.setProperty('--invoice-print-scale', '1');
                content.style.zoom = '1';

                const widthScale = maxPrintableWidth / Math.max(content.scrollWidth, 1);
                const heightScale = maxPrintableHeight / Math.max(content.scrollHeight, 1);
                const scale = Math.min(1, widthScale, heightScale);

                body.style.setProperty(
                    '--invoice-print-scale',
                    Math.max(0.45, Math.floor(scale * 1000) / 1000).toString()
                );
                content.style.zoom = '';
            };

            window.addEventListener('beforeprint', fitInvoiceToA4);
        })();
    </script>
@endpush
