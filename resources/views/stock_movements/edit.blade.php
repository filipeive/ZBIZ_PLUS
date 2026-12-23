@extends('layouts.app')

@section('title', __('stock_movements.edit.title'))
@section('page-title', __('stock_movements.edit.page_title'))
@php
    $titleIcon = 'fas fa-edit';
@endphp

@section('breadcrumbs')
    <li class="breadcrumb-item">
        <a href="{{ route('stock-movements.index') }}">{{ __('stock_movements.edit.breadcrumb_list') }}</a>
    </li>
    <li class="breadcrumb-item">
        <a href="{{ route('stock-movements.show', $stockMovement) }}">{{ __('stock_movements.edit.breadcrumb_item', ['id' => $stockMovement->id]) }}</a>
    </li>
    <li class="breadcrumb-item active">{{ __('stock_movements.edit.breadcrumb_edit') }}</li>
@endsection

@push('styles')
<style>
    .movement-preview {
        background: var(--content-bg);
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-lg);
        padding: 1.5rem;
        margin-top: 1rem;
    }

    .movement-icon {
        width: 80px;
        height: 80px;
        border-radius: var(--border-radius-lg);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        transition: var(--transition);
    }

    .form-section {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-lg);
        padding: 2rem;
        margin-bottom: 1.5rem;
    }

    .form-section h5 {
        color: var(--text-primary);
        margin-bottom: 1.5rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid var(--primary-blue);
        font-weight: 600;
    }

    .required-field::after {
        content: " *";
        color: var(--danger-red);
        font-weight: bold;
    }

    .movement-type-card {
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius-lg);
        padding: 1.5rem;
        cursor: pointer;
        transition: var(--transition);
        text-align: center;
        background: var(--card-bg);
    }

    .movement-type-card:hover {
        border-color: var(--primary-blue);
        transform: translateY(-2px);
        box-shadow: var(--shadow);
    }

    .movement-type-card.selected {
        border-color: var(--primary-blue);
        background: rgba(91, 155, 213, 0.1);
    }

    .movement-type-card .type-icon {
        font-size: 2rem;
        margin-bottom: 0.75rem;
    }

    .movement-type-card.in .type-icon {
        color: var(--success-green);
    }

    .movement-type-card.out .type-icon {
        color: var(--danger-red);
    }

    .movement-type-card.adjustment .type-icon {
        color: var(--warning-orange);
    }

    .warning-alert {
        background: rgba(255, 193, 7, 0.1);
        border: 1px solid var(--warning-orange);
        border-radius: var(--border-radius);
        padding: 1rem;
        margin-bottom: 1.5rem;
    }
</style>
@endpush

@section('content')
    <!-- Warning Alert -->
    <div class="warning-alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle text-warning me-3 fs-4"></i>
            <div>
                <h6 class="mb-1 text-warning">{{ __('stock_movements.edit.warning_title') }}</h6>
                <p class="mb-0 text-muted">
                    {{ __('stock_movements.edit.warning_text') }}
                </p>
            </div>
        </div>
    </div>

    <form action="{{ route('stock-movements.update', $stockMovement) }}" method="POST" id="movement-form">
        @csrf
        @method('PUT')
        
        <div class="row">
            <div class="col-lg-8">
                <!-- Informações do Produto -->
                <div class="form-section">
                    <h5>
                        <i class="fas fa-cube me-2 text-primary"></i>
                        {{ __('stock_movements.edit.sec_product') }}
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="product_id" class="form-label required-field">{{ __('stock_movements.edit.product_label') }}</label>
                            <select class="form-select @error('product_id') is-invalid @enderror" 
                                    id="product_id" name="product_id" required>
                                <option value="">{{ __('stock_movements.edit.select_product') }}</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" 
                                            data-type="{{ $product->type }}"
                                            {{ (old('product_id', $stockMovement->product_id) == $product->id) ? 'selected' : '' }}>
                                        {{ $product->name }} 
                                        @if($product->type === 'service')
                                            {{ __('stock_movements.edit.type_service') }}
                                        @else
                                            {{ __('stock_movements.edit.type_product') }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('product_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Tipo de Movimento -->
                <div class="form-section">
                    <h5>
                        <i class="fas fa-exchange-alt me-2 text-primary"></i>
                        {{ __('stock_movements.edit.sec_type') }}
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="movement-type-card in {{ old('movement_type', $stockMovement->movement_type) == 'in' ? 'selected' : '' }}" data-type="in">
                                <div class="type-icon">
                                    <i class="fas fa-arrow-up"></i>
                                </div>
                                <h6 class="fw-bold">{{ __('stock_movements.edit.card_in_title') }}</h6>
                                <small class="text-muted">{{ __('stock_movements.edit.card_in_desc') }}</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="movement-type-card out {{ old('movement_type', $stockMovement->movement_type) == 'out' ? 'selected' : '' }}" data-type="out">
                                <div class="type-icon">
                                    <i class="fas fa-arrow-down"></i>
                                </div>
                                <h6 class="fw-bold">{{ __('stock_movements.edit.card_out_title') }}</h6>
                                <small class="text-muted">{{ __('stock_movements.edit.card_out_desc') }}</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="movement-type-card adjustment {{ old('movement_type', $stockMovement->movement_type) == 'adjustment' ? 'selected' : '' }}" data-type="adjustment">
                                <div class="type-icon">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <h6 class="fw-bold">{{ __('stock_movements.edit.card_adj_title') }}</h6>
                                <small class="text-muted">{{ __('stock_movements.edit.card_adj_desc') }}</small>
                            </div>
                        </div>
                    </div>
                    
                    <input type="hidden" name="movement_type" id="movement_type" 
                           value="{{ old('movement_type', $stockMovement->movement_type) }}" required>
                    @error('movement_type')
                        <div class="text-danger mt-2">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Detalhes do Movimento -->
                <div class="form-section">
                    <h5>
                        <i class="fas fa-info-circle me-2 text-primary"></i>
                        {{ __('stock_movements.edit.sec_details') }}
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="quantity" class="form-label required-field">{{ __('stock_movements.edit.qty_label') }}</label>
                            <input type="number" class="form-control @error('quantity') is-invalid @enderror" 
                                   id="quantity" name="quantity" min="1" 
                                   value="{{ old('quantity', $stockMovement->quantity) }}" required>
                            @error('quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="movement_date" class="form-label required-field">{{ __('stock_movements.edit.date_label') }}</label>
                            <input type="date" class="form-control @error('movement_date') is-invalid @enderror" 
                                   id="movement_date" name="movement_date" 
                                   value="{{ old('movement_date', $stockMovement->movement_date->format('Y-m-d')) }}" required>
                            @error('movement_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="reason" class="form-label">{{ __('stock_movements.edit.reason_label') }}</label>
                            <textarea class="form-control @error('reason') is-invalid @enderror" 
                                      id="reason" name="reason" rows="3" 
                                      placeholder="{{ __('stock_movements.edit.reason_ph') }}">{{ old('reason', $stockMovement->reason) }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Informações de Auditoria -->
                <div class="form-section">
                    <h5>
                        <i class="fas fa-history me-2 text-primary"></i>
                        {{ __('stock_movements.edit.sec_history') }}
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('stock_movements.edit.created_by') }}</label>
                            <div class="form-control-plaintext">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" 
                                         style="width: 24px; height: 24px;">
                                        <small class="text-white fw-bold">
                                            {{ substr($stockMovement->user->name ?? 'S', 0, 1) }}
                                        </small>
                                    </div>
                                    <span>{{ $stockMovement->user->name ?? __('stock_movements.edit.system') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">{{ __('stock_movements.edit.created_at') }}</label>
                            <div class="form-control-plaintext">
                                {{ $stockMovement->created_at->format('d/m/Y H:i') }}
                            </div>
                        </div>

                        @if($stockMovement->updated_at != $stockMovement->created_at)
                            <div class="col-md-6">
                                <label class="form-label">{{ __('stock_movements.edit.updated_at') }}</label>
                                <div class="form-control-plaintext">
                                    {{ $stockMovement->updated_at->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Preview do Movimento -->
                <div class="movement-preview" id="movement-preview">
                    <div class="text-center">
                        <div class="movement-icon" id="preview-icon">
                            @switch($stockMovement->movement_type)
                                @case('in')
                                    <i class="fas fa-arrow-up text-white fs-2"></i>
                                @break
                                @case('out')
                                    <i class="fas fa-arrow-down text-white fs-2"></i>
                                @break
                                @case('adjustment')
                                    <i class="fas fa-edit text-white fs-2"></i>
                                @break
                                @default
                                    <i class="fas fa-question-circle text-muted fs-2"></i>
                            @endswitch
                        </div>
                        <h6 id="preview-type">
                            @switch($stockMovement->movement_type)
                                @case('in')
                                    {{ __('stock_movements.edit.preview_in_title') }}
                                @break
                                @case('out')
                                    {{ __('stock_movements.edit.preview_out_title') }}
                                @break
                                @case('adjustment')
                                    {{ __('stock_movements.edit.preview_adj_title') }}
                                @break
                                @default
                                    {{ __('stock_movements.edit.preview_default_title') }}
                            @endswitch
                        </h6>
                        <p class="text-muted mb-3" id="preview-description">
                            @switch($stockMovement->movement_type)
                                @case('in')
                                    {{ __('stock_movements.edit.preview_in_desc') }}
                                @break
                                @case('out')
                                    {{ __('stock_movements.edit.preview_out_desc') }}
                                @break
                                @case('adjustment')
                                    {{ __('stock_movements.edit.preview_adj_desc') }}
                                @break
                                @default
                                    {{ __('stock_movements.edit.preview_default_desc') }}
                            @endswitch
                        </p>
                        
                        <div class="row g-2 text-start" id="preview-details">
                            <div class="col-6">
                                <strong>{{ __('stock_movements.edit.preview_product_label') }}</strong>
                            </div>
                            <div class="col-6" id="preview-product">
                                {{ $stockMovement->product->name ?? __('stock_movements.edit.product_removed') }}
                            </div>
                            <div class="col-6">
                                <strong>{{ __('stock_movements.edit.preview_type_label') }}</strong>
                            </div>
                            <div class="col-6" id="preview-movement-type">
                                @switch($stockMovement->movement_type)
                                    @case('in')
                                        <span class="badge badge-success">{{ __('stock_movements.edit.card_in_title') }}</span>
                                    @break
                                    @case('out')
                                        <span class="badge badge-danger">{{ __('stock_movements.edit.card_out_title') }}</span>
                                    @break
                                    @case('adjustment')
                                        <span class="badge badge-warning">{{ __('stock_movements.edit.card_adj_title') }}</span>
                                    @break
                                @endswitch
                            </div>
                            <div class="col-6">
                                <strong>{{ __('stock_movements.edit.preview_qty_label') }}</strong>
                            </div>
                            <div class="col-6" id="preview-quantity">
                                {{ $stockMovement->quantity }}
                            </div>
                            <div class="col-6">
                                <strong>{{ __('stock_movements.edit.preview_date_label') }}</strong>
                            </div>
                            <div class="col-6" id="preview-date">
                                {{ $stockMovement->movement_date->format('d/m/Y') }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ações -->
                <div class="d-grid gap-2 mt-3">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-save me-2"></i>{{ __('stock_movements.edit.save_changes') }}
                    </button>
                    <a href="{{ route('stock-movements.show', $stockMovement) }}" class="btn btn-outline-primary">
                        <i class="fas fa-eye me-2"></i>{{ __('stock_movements.edit.view_details') }}
                    </a>
                    <a href="{{ route('stock-movements.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>{{ __('stock_movements.edit.back_to_list') }}
                    </a>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const movementTypeCards = document.querySelectorAll('.movement-type-card');
        const movementTypeInput = document.getElementById('movement_type');
        const productSelect = document.getElementById('product_id');
        const quantityInput = document.getElementById('quantity');
        const dateInput = document.getElementById('movement_date');

        // Preview elements
        const previewIcon = document.getElementById('preview-icon');
        const previewType = document.getElementById('preview-type');
        const previewDescription = document.getElementById('preview-description');
        const previewProduct = document.getElementById('preview-product');
        const previewMovementType = document.getElementById('preview-movement-type');
        const previewQuantity = document.getElementById('preview-quantity');
        const previewDate = document.getElementById('preview-date');

        // Initialize preview with current values
        updatePreview();

        // Movement type selection
        movementTypeCards.forEach(card => {
            card.addEventListener('click', function() {
                // Remove selected class from all cards
                movementTypeCards.forEach(c => c.classList.remove('selected'));
                
                // Add selected class to clicked card
                this.classList.add('selected');
                
                // Set hidden input value
                const type = this.dataset.type;
                movementTypeInput.value = type;
                
                updatePreview();
            });
        });

        // Update preview when inputs change
        [productSelect, quantityInput, dateInput].forEach(input => {
            input.addEventListener('change', updatePreview);
            input.addEventListener('input', updatePreview);
        });

        function updatePreview() {
            const selectedType = movementTypeInput.value;
            const selectedProduct = productSelect.options[productSelect.selectedIndex];
            const quantity = quantityInput.value;
            const date = dateInput.value;

            if (selectedType) {
                // Update icon and colors based on movement type
                switch (selectedType) {
                    case 'in':
                        previewIcon.innerHTML = '<i class="fas fa-arrow-up text-white fs-2"></i>';
                        previewIcon.style.background = 'linear-gradient(45deg, var(--success-green), #22C55E)';
                        previewType.textContent = @js(__('stock_movements.edit.preview_in_title'));
                        previewDescription.textContent = @js(__('stock_movements.edit.preview_in_desc'));
                        previewMovementType.innerHTML = '<span class="badge badge-success">' + @js(__('stock_movements.edit.card_in_title')) + '</span>';
                        break;
                    case 'out':
                        previewIcon.innerHTML = '<i class="fas fa-arrow-down text-white fs-2"></i>';
                        previewIcon.style.background = 'linear-gradient(45deg, var(--danger-red), #EF4444)';
                        previewType.textContent = @js(__('stock_movements.edit.preview_out_title'));
                        previewDescription.textContent = @js(__('stock_movements.edit.preview_out_desc'));
                        previewMovementType.innerHTML = '<span class="badge badge-danger">' + @js(__('stock_movements.edit.card_out_title')) + '</span>';
                        break;
                    case 'adjustment':
                        previewIcon.innerHTML = '<i class="fas fa-edit text-white fs-2"></i>';
                        previewIcon.style.background = 'linear-gradient(45deg, var(--warning-orange), #F59E0B)';
                        previewType.textContent = @js(__('stock_movements.edit.preview_adj_title'));
                        previewDescription.textContent = @js(__('stock_movements.edit.preview_adj_desc'));
                        previewMovementType.innerHTML = '<span class="badge badge-warning">' + @js(__('stock_movements.edit.card_adj_title')) + '</span>';
                        break;
                }
            }

            // Update preview details
            previewProduct.textContent = selectedProduct.text || previewProduct.textContent;
            previewQuantity.textContent = quantity || previewQuantity.textContent;
            previewDate.textContent = date ? new Date(date).toLocaleDateString('pt-BR') : previewDate.textContent;
        }

        // Form validation
        const form = document.getElementById('movement-form');
        form.addEventListener('submit', function(e) {
            if (!movementTypeInput.value) {
                e.preventDefault();
                showToast(@js(__('stock_movements.edit.js_select_type')), 'warning');
                return false;
            }

            const form = e.currentTarget;
            if (form.dataset.zbConfirmed === '1') {
                delete form.dataset.zbConfirmed;
                return true;
            }

            e.preventDefault();
            window.zbConfirm(@js(__('stock_movements.edit.js_confirm_save'))).then((confirmed) => {
                if (confirmed) {
                    form.dataset.zbConfirmed = '1';
                    form.submit();
                }
            });
            return false;
        });
    });
</script>
@endpush