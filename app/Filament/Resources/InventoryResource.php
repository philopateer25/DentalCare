<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InventoryResource\Pages;
use App\Filament\Resources\InventoryResource\RelationManagers\BatchesRelationManager;
use App\Models\InventoryItem;
use App\Models\Practice;
use App\Models\Supplier;
use App\Services\CurrencyHelper;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = InventoryItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'Clinic Operations';

    protected static ?string $navigationLabel = 'Inventory & Tools';

    protected static ?string $modelLabel = 'Inventory Item';

    protected static ?string $pluralModelLabel = 'Inventory & Dental Tools';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        if ($tenant && !\App\Services\FeatureManager::isEnabled('inventory', $tenant)) {
            return false;
        }

        return parent::canAccess();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Inventory Details')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make(__('General Information'))
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Item / Tool Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder(__('e.g. Gracey Curette #13/14, Filtek Z250 Composite A2')),
                                Forms\Components\TextInput::make('brand')
                                    ->label('Brand / Manufacturer')
                                    ->maxLength(150)
                                    ->placeholder(__('e.g. Hu-Friedy, 3M Oral Care, Dentsply, Kerr')),
                                Forms\Components\Select::make('supplier_id')
                                    ->label('Preferred Supplier')
                                    ->relationship('supplier', 'name', fn ($query) => $query->where('practice_id', \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id)->where('is_active', true))
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\Hidden::make('practice_id')
                                            ->default(fn () => \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id),
                                        Forms\Components\TextInput::make('name')->required()->label('Supplier Name'),
                                        Forms\Components\TextInput::make('contact_person')->label('Contact Person'),
                                        Forms\Components\TextInput::make('phone')->tel(),
                                        Forms\Components\TextInput::make('email')->email(),
                                    ]),
                                Forms\Components\Select::make('category')
                                    ->label('Clinical Category')
                                    ->options([
                                        'Diagnostic & Examination' => __('Diagnostic & Examination (Mirrors, Probes, Explorers)'),
                                        'Operative & Restorative' => __('Operative & Restorative (Composites, Bonding, Amalgams)'),
                                        'Endodontics' => __('Endodontics (Files, Motors, Obturation, Sealers)'),
                                        'Periodontics & Hygiene' => __('Periodontics & Hygiene (Scalers, Curettes, Bone Grafts)'),
                                        'Oral Surgery & Extractions' => __('Oral Surgery & Extractions (Forceps, Elevators, Sutures)'),
                                        'Prosthodontics & Impression' => __('Prosthodontics & Impression (Alginate, Cements, Crowns)'),
                                        'Orthodontics' => __('Orthodontics (Brackets, Archwires, Pliers, Elastomerics)'),
                                        'Pediatric Dentistry' => __('Pediatric Dentistry (Stainless Steel Crowns, Fluoride)'),
                                        'Dental Implantology' => __('Dental Implantology (Implants, Drivers, Abutments, Motors)'),
                                        'Sterilization & Infection Control' => __('Sterilization & Infection Control (Autoclaves, Pouches, Solutions)'),
                                        'Local Anesthesia & Pharma' => __('Local Anesthesia & Pharma (Articaine, Lidocaine, Needles)'),
                                        'Radiology & Imaging' => __('Radiology & Imaging (Phosphor Plates, Sensors, Positioners)'),
                                        'Dental Equipment & Handpieces' => __('Dental Equipment & Handpieces (High-Speed, Low-Speed, Turbines)'),
                                        'Lab & CAD/CAM Supplies' => __('Lab & CAD/CAM Supplies (Zirconia Blocks, PMMA, Wax)'),
                                        'Consumables & PPE' => __('Consumables & PPE (Gloves, Masks, Bibs, Cotton Rolls, Saliva Ejectors)'),
                                        'Rare & Specialty Instruments' => __('Rare & Specialty Instruments (Microsurgical, Sinus Lift, Tunneling)'),
                                    ])
                                    ->required()
                                    ->searchable(),
                                Forms\Components\TextInput::make('sub_category')
                                    ->label('Sub-Category / Type')
                                    ->placeholder(__('e.g. Rotary Files, Matrix Systems, Ultrasonic Inserts, Hemostats')),
                                Forms\Components\Hidden::make('practice_id')
                                    ->default(fn () => \Filament\Facades\Filament::getTenant()?->id ?? auth()->user()?->practice_id),
                            ])->columns(2),

                        Forms\Components\Tabs\Tab::make(__('Pricing & Identification'))
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\TextInput::make('sku')
                                    ->label('SKU / Catalog Number')
                                    ->default(fn () => 'SKU-' . str_pad((string) (InventoryItem::max('id') + 1), 5, '0', STR_PAD_LEFT))
                                    ->maxLength(50)
                                    ->unique(ignoreRecord: true)
                                    ->placeholder(__('Auto-generated (e.g. SKU-00001)')),
                                Forms\Components\TextInput::make('barcode')
                                    ->label('Barcode / UPC / GTIN')
                                    ->default(fn () => 'BAR-' . date('Ymd') . '-' . str_pad((string) (InventoryItem::max('id') + 1), 4, '0', STR_PAD_LEFT))
                                    ->maxLength(100)
                                    ->placeholder(__('Auto-generated barcode')),
                                Forms\Components\Select::make('unit')
                                    ->label('Unit of Measurement')
                                    ->options([
                                        'pcs' => __('Piece (pcs)'),
                                        'box' => __('Box'),
                                        'set' => __('Set / Kit'),
                                        'pack' => __('Pack'),
                                        'syringes' => __('Syringes'),
                                        'carpules' => __('Carpules / Cartridges'),
                                        'bottles' => __('Bottles'),
                                        'vials' => __('Vials'),
                                        'rolls' => __('Rolls'),
                                        'tubes' => __('Tubes'),
                                        'ml' => __('Milliliters (ml)'),
                                        'grams' => __('Grams (g)'),
                                        'pairs' => __('Pairs'),
                                    ])
                                    ->default('pcs')
                                    ->required(),
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Unit Cost Price')
                                    ->numeric()
                                    ->prefix(fn () => CurrencyHelper::symbol())
                                    ->default(0.00)
                                    ->required(),
                                Forms\Components\TextInput::make('selling_price')
                                    ->label('Procedure / Patient Billing Price (Optional)')
                                    ->numeric()
                                    ->prefix(fn () => CurrencyHelper::symbol())
                                    ->helperText(__('If billable directly on patient invoice')),
                            ])->columns(2),

                        Forms\Components\Tabs\Tab::make(__('Storage & Inventory Control'))
                            ->icon('heroicon-o-building-storefront')
                            ->schema([
                                Forms\Components\TextInput::make('storage_location')
                                    ->label('Storage Location / Bin / Cabinet')
                                    ->placeholder(__('e.g. Sterilization Room Shelf 2, Operatory 1 Cabinet B, Refrigerator')),
                                Forms\Components\TextInput::make('min_reorder_level')
                                    ->label('Minimum Stock Alert Level')
                                    ->helperText(__('Trigger low stock warning when remaining units drop below this number'))
                                    ->numeric()
                                    ->default(5)
                                    ->required(),
                                Forms\Components\TextInput::make('reorder_quantity')
                                    ->label('Standard Reorder Quantity')
                                    ->helperText(__('Quantity to request upon supplier purchase order'))
                                    ->numeric()
                                    ->default(20)
                                    ->required(),
                                Forms\Components\Toggle::make('has_expiration')
                                    ->label('Requires Expiration Tracking')
                                    ->helperText(__('Enable if this item (anesthetics, composites, cement, biologicals) has expiry dates'))
                                    ->default(true),
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Active in Clinic Catalog')
                                    ->default(true),
                                Forms\Components\Textarea::make('description')
                                    ->label('Clinical Notes & Tool Instructions')
                                    ->placeholder(__('Usage guidelines, maintenance instructions, sterilization temperature, etc.'))
                                    ->columnSpanFull(),
                            ])->columns(2),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Item & Tool Name')
                    ->searchable(['name', 'brand', 'sku'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (InventoryItem $record): ?string => $record->brand ? "Brand: {$record->brand}" : null),
                Tables\Columns\TextColumn::make('category')
                    ->label('Category')
                    ->badge()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->placeholder(__('Direct / Multi'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('unit_price')
                    ->label('Unit Cost')
                    ->money(fn () => CurrencyHelper::currentCurrency())
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_stock')
                    ->label('Available Stock')
                    ->state(fn (InventoryItem $record): string => $record->total_stock . ' ' . __($record->unit))
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('stock_status')
                    ->label('Stock Status')
                    ->badge()
                    ->state(fn (InventoryItem $record): string => $record->stock_status)
                    ->color(fn (string $state): string => match ($state) {
                        'Out of Stock' => 'danger',
                        'Low Stock' => 'warning',
                        'In Stock' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('earliest_expiry')
                    ->label('Earliest Expiry')
                    ->date()
                    ->placeholder(__('No Expiry'))
                    ->sortable()
                    ->badge()
                    ->color(function ($state): string {
                        if (! $state) {
                            return 'gray';
                        }
                        $date = \Carbon\Carbon::parse($state);
                        if ($date->isPast()) {
                            return 'danger';
                        }
                        if ($date->diffInDays(now()) <= 60) {
                            return 'warning';
                        }

                        return 'success';
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('storage_location')
                    ->label('Location')
                    ->placeholder(__('Unassigned'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'Diagnostic & Examination' => __('Diagnostic & Examination'),
                        'Operative & Restorative' => __('Operative & Restorative'),
                        'Endodontics' => __('Endodontics'),
                        'Periodontics & Hygiene' => __('Periodontics & Hygiene'),
                        'Oral Surgery & Extractions' => __('Oral Surgery & Extractions'),
                        'Prosthodontics & Impression' => __('Prosthodontics & Impression'),
                        'Orthodontics' => __('Orthodontics'),
                        'Pediatric Dentistry' => __('Pediatric Dentistry'),
                        'Dental Implantology' => __('Dental Implantology'),
                        'Sterilization & Infection Control' => __('Sterilization & Infection Control'),
                        'Local Anesthesia & Pharma' => __('Local Anesthesia & Pharma'),
                        'Radiology & Imaging' => __('Radiology & Imaging'),
                        'Dental Equipment & Handpieces' => __('Dental Equipment & Handpieces'),
                        'Lab & CAD/CAM Supplies' => __('Lab & CAD/CAM Supplies'),
                        'Consumables & PPE' => __('Consumables & PPE'),
                        'Rare & Specialty Instruments' => __('Rare & Specialty Instruments'),
                    ]),
                Tables\Filters\SelectFilter::make('supplier_id')
                    ->label('Supplier')
                    ->relationship('supplier', 'name'),
                Tables\Filters\Filter::make('low_stock')
                    ->label('Low / Out of Stock')
                    ->query(fn (Builder $query): Builder => $query->where(function ($q) {
                        $q->whereDoesntHave('batches')
                            ->orWhereRaw('(SELECT COALESCE(SUM(quantity_remaining), 0) FROM inventory_batches WHERE inventory_batches.inventory_item_id = inventory_items.id) <= inventory_items.min_reorder_level');
                    })),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Expiring in 60 Days / Expired')
                    ->query(fn (Builder $query): Builder => $query->whereHas('batches', function ($q) {
                        $q->whereNotNull('expiry_date')
                            ->where('quantity_remaining', '>', 0)
                            ->where('expiry_date', '<=', now()->addDays(60));
                    })),
            ])
            ->actions([
                Tables\Actions\Action::make('adjustStock')
                    ->label('Adjust Stock')
                    ->icon('heroicon-o-scale')
                    ->color('warning')
                    ->visible(fn (InventoryItem $record): bool => auth()->user()?->can('adjustStock', $record) ?? false)
                    ->form([
                        Forms\Components\Select::make('type')
                            ->label('Adjustment Type')
                            ->options([
                                'addition' => __('Increase Stock (Purchase / Addition / Recount)'),
                                'subtraction' => __('Decrease Stock (Waste / Damaged / Expired / Recount)'),
                            ])
                            ->default('addition')
                            ->required()
                            ->live(),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required(),
                        Forms\Components\Select::make('inventory_batch_id')
                            ->label('Target Batch (Optional)')
                            ->options(fn (InventoryItem $record) => $record->batches()->pluck('batch_number', 'id'))
                            ->placeholder(__('Auto / FIFO Batches'))
                            ->searchable(),
                        Forms\Components\TextInput::make('unit_cost')
                            ->label('Unit Cost')
                            ->numeric()
                            ->prefix(fn () => CurrencyHelper::symbol())
                            ->visible(fn (Forms\Get $get) => $get('type') === 'addition'),
                        Forms\Components\Textarea::make('reason')
                            ->label('Reason for Adjustment')
                            ->placeholder(__('e.g., Annual physical inventory count discrepancy, broken seal, expired batch'))
                            ->required(),
                    ])
                    ->action(function (InventoryItem $record, array $data): void {
                        $service = app(\App\Services\InventoryStockService::class);
                        $batch = !empty($data['inventory_batch_id']) ? \App\Models\InventoryBatch::find($data['inventory_batch_id']) : null;
                        
                        try {
                            $service->adjustStock(
                                item: $record,
                                quantity: (int) $data['quantity'],
                                type: $data['type'],
                                reason: $data['reason'],
                                batch: $batch,
                                unitCost: !empty($data['unit_cost']) ? (float) $data['unit_cost'] : null
                            );
                            \Filament\Notifications\Notification::make()
                                ->title(__('Stock Adjusted'))
                                ->success()
                                ->send();
                        } catch (\InvalidArgumentException $e) {
                            \Filament\Notifications\Notification::make()
                                ->title(__('Stock Adjustment Failed'))
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            BatchesRelationManager::class,
            \App\Filament\Resources\InventoryResource\RelationManagers\MovementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInventories::route('/'),
            'create' => Pages\CreateInventory::route('/create'),
            'edit' => Pages\EditInventory::route('/{record}/edit'),
        ];
    }
}
