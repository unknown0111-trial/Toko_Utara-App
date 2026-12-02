<div class="modal fade" id="checkoutModal" tabindex="-1" role="dialog" aria-labelledby="checkoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="checkoutModalLabel">
                    <i class="bi bi-cart-check text-primary"></i> Konfirmasi Penjualan
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="checkout-form" action="{{ route('app.pos.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    @if (session()->has('checkout_message'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <div class="alert-body">
                                <span>{{ session('checkout_message') }}</span>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
                            </div>
                        </div>
                    @endif
                    <div class="row">
                        <div class="col-lg-7">
                            <input type="hidden" value="{{ $customer_id }}" name="customer_id">
                            <input type="hidden" value="{{ $global_tax }}" name="tax_percentage">
                            <input type="hidden" value="{{ $global_discount }}" name="discount_percentage">
                            <input type="hidden" value="{{ $shipping }}" name="shipping_amount">

                            <div class="form-row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label for="total_amount">Total Tagihan</label>
                                        <input id="total_amount" type="number" step="any" class="form-control" name="total_amount" value="{{ $total_amount }}" readonly required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label for="paid_amount">Uang Diterima (Rp) <span class="text-danger">*</span></label>
                                        <input id="paid_amount" type="number" step="any" min="0" inputmode="decimal" class="form-control" name="paid_amount" value="{{ $total_amount }}" required>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="payment_method">Metode Pembayaran <span class="text-danger">*</span></label>
                                <select class="form-control" name="payment_method" id="payment_method" required>
                                    <option value="Cash">Tunai</option>
                                    <option value="Credit Card">Kartu Kredit</option>
                                    <option value="Bank Transfer">Transfer Bank</option>
                                    <option value="Cheque">Cek</option>
                                    <option value="Other">Lainnya</option>
                                </select>
                            </div>

                            <div class="alert alert-info mb-3" id="cash-change-preview" aria-live="polite">
                                <strong>Kembalian:</strong> <span id="change-preview-value">Rp 0</span>
                            </div>
                            <div class="small text-danger mb-3" id="payment-validation-message" role="alert"></div>

                            <div class="form-group">
                                <label for="note">Catatan (Opsional)</label>
                                <textarea name="note" id="note" rows="4" class="form-control"></textarea>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <tr>
                                        <th>Total Produk</th>
                                        <td><span class="badge badge-success">{{ Cart::instance($cart_instance)->count() }}</span></td>
                                    </tr>
                                    <tr>
                                        <th>Pajak Pesanan ({{ $global_tax }}%)</th>
                                        <td>(+) {{ format_currency(Cart::instance($cart_instance)->tax()) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Diskon ({{ $global_discount }}%)</th>
                                        <td>(-) {{ format_currency(Cart::instance($cart_instance)->discount()) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Ongkos Kirim</th>
                                        <td>(+) {{ format_currency($shipping) }}</td>
                                    </tr>
                                    <tr class="text-primary">
                                        <th>Total Akhir</th>
                                        @php $total_with_shipping = (float) Cart::instance($cart_instance)->total(2, '.', '') + (float) $shipping; @endphp
                                        <th>(=) {{ format_currency($total_with_shipping) }}</th>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

@once
    @push('page_scripts')
        <script>
            (function () {
                const initCashChangePreview = function () {
                    const form = document.getElementById('checkout-form');
                    if (!form || form.dataset.changePreviewReady === '1') return;
                    form.dataset.changePreviewReady = '1';

                    const totalInput = document.getElementById('total_amount');
                    const receivedInput = document.getElementById('paid_amount');
                    const methodInput = document.getElementById('payment_method');
                    const preview = document.getElementById('cash-change-preview');
                    const value = document.getElementById('change-preview-value');
                    const validationMessage = document.getElementById('payment-validation-message');
                    const formatter = new Intl.NumberFormat('id-ID', {
                        style: 'currency', currency: 'IDR', maximumFractionDigits: 0
                    });

                    const updatePreview = function () {
                        const total = Number(totalInput.value || 0);
                        const received = Number(receivedInput.value || 0);
                        const isCash = methodInput.value === 'Cash';
                        const isOverpaidNonCash = !isCash && received > total;
                        const change = isCash ? Math.max(0, received - total) : 0;

                        value.textContent = formatter.format(change);
                        preview.style.display = isCash ? '' : 'none';
                        validationMessage.textContent = isOverpaidNonCash
                            ? 'Pembayaran non-tunai tidak boleh melebihi total tagihan.'
                            : '';
                        receivedInput.setCustomValidity(isOverpaidNonCash
                            ? 'Pembayaran non-tunai tidak boleh melebihi total tagihan.'
                            : '');
                    };

                    receivedInput.addEventListener('input', updatePreview);
                    methodInput.addEventListener('change', updatePreview);
                    updatePreview();
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initCashChangePreview);
                } else {
                    initCashChangePreview();
                }
                document.addEventListener('shown.bs.modal', initCashChangePreview);
            })();
        </script>
    @endpush
@endonce
