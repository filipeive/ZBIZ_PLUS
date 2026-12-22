<div class="modal fade" id="editDebtModal" tabindex="-1" aria-labelledby="editDebtModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editDebtModalLabel">
                    <i class="fas fa-edit me-1"></i> {{ __('debts.edit.header_title') }} #{{ $debt->id }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('debts.update', $debt) }}" method="POST" id="edit-debt-form">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="fw-semibold">{{ __('debts.partials.debt_type_colon') }}</p>
                            <p>
                                <span class="badge bg-secondary">
                                    <i class="fas {{ $debt->debt_type_icon }}"></i>
                                    {{ $debt->debt_type_text }}
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="fw-semibold">{{ __('debts.partials.original_amount_colon') }}</p>
                            <p class="fw-bold">{{ $debt->formatted_original_amount }}</p>
                        </div>
                    </div>
                    
                    @if($debt->isProductDebt())
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_customer_name" class="form-label fw-semibold">{{ __('debts.partials.label_customer_name') }}</label>
                                <input type="text" name="customer_name" id="edit_customer_name" class="form-control" value="{{ old('customer_name', $debt->customer_name) }}">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_customer_phone" class="form-label fw-semibold">{{ __('debts.partials.label_phone') }}</label>
                                <input type="tel" name="customer_phone" id="edit_customer_phone" class="form-control" value="{{ old('customer_phone', $debt->customer_phone) }}">
                            </div>
                        </div>
                    @else
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_employee_name" class="form-label fw-semibold">{{ __('debts.partials.employee_name') }}</label>
                                <input type="text" name="employee_name" id="edit_employee_name" class="form-control" value="{{ old('employee_name', $debt->employee_name) }}">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_employee_phone" class="form-label fw-semibold">{{ __('debts.partials.label_phone') }}</label>
                                <input type="tel" name="employee_phone" id="edit_employee_phone" class="form-control" value="{{ old('employee_phone', $debt->employee_phone) }}">
                            </div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="edit_description" class="form-label fw-semibold">{{ __('debts.partials.description') }}</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3">{{ old('description', $debt->description) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_notes" class="form-label fw-semibold">{{ __('debts.partials.notes') }}</label>
                        <textarea name="notes" id="edit_notes" class="form-control" rows="3">{{ old('notes', $debt->notes) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_due_date" class="form-label fw-semibold">{{ __('debts.edit.label_due_date') }}</label>
                        <input type="date" name="due_date" id="edit_due_date" class="form-control" value="{{ old('due_date', $debt->due_date ? $debt->due_date->format('Y-m-d') : '') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('debts.pay.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('debts.edit.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>