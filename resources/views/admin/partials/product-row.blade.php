@php
    $prefix = $group.'['.$index.']';
    $isPhoto = $group === 'images';
    $saved = ! empty($row['id']);
    $amount = (string) ($row['amount'] ?? '');
    if (preg_match('/^\d+\.\d+$/', $amount)) {
        $amount = rtrim(rtrim($amount, '0'), '.');
    }
@endphp
<fieldset class="child">
    <legend class="sr-only">{{ $isPhoto ? 'រូបថត' : 'ទំហំកញ្ចប់' }} <span data-position></span></legend>
    @if($saved)<input type="hidden" name="{{ $prefix }}[id]" value="{{ $row['id'] }}">@endif
    <div class="child-header">
        <strong>
            <x-admin-icon :name="$isPhoto ? 'production' : 'products'" />
            {{ $isPhoto ? 'រូបថត' : 'ទំហំកញ្ចប់' }} <span data-position></span>
        </strong>
        @if($isPhoto)
            <span class="cover-tag" data-cover hidden>រូបគម្រប</span>
            <button type="button" class="make-cover" data-move="first" hidden>ដាក់ជារូបគម្រប</button>
        @endif
        <label class="child-order">លំដាប់បង្ហាញ
            <input type="number" min="0" max="999999" name="{{ $prefix }}[sort_order]"
                value="{{ $row['sort_order'] ?? $index }}" data-order>
        </label>
        <div class="child-actions">
            <button type="button" data-move="up" hidden aria-label="រំកិលឡើងលើ" title="រំកិលឡើងលើ"><x-admin-icon name="arrow" /></button>
            <button type="button" data-move="down" hidden aria-label="រំកិលចុះក្រោម" title="រំកិលចុះក្រោម"><x-admin-icon name="arrow" /></button>
            <label class="check">
                <input type="checkbox" value="1" name="{{ $prefix }}[remove]" data-remove @checked($row['remove'] ?? false)>
                <span>{{ $saved ? 'លុបពេលរក្សាទុក' : 'ដកចេញ' }}</span>
                <span>បោះបង់ការលុប</span>
            </label>
        </div>
    </div>
    @if($isPhoto)
        <div class="photo-fields">
            <div class="photo-thumb">
                @if($saved)
                    <a href="{{ route('media', ['image', $row['id']]) }}" target="_blank" rel="noopener">
                        <img src="{{ route('media', ['image', $row['id']]) }}" alt="{{ ($row['alt'] ?? '') ?: 'មើលរូបពេញ' }}">
                    </a>
                @else
                    <x-admin-icon name="production" />
                @endif
                <img data-photo-preview hidden alt="រូបថតដែលបានជ្រើសរើស">
            </div>
            <div>
                <div class="photo-picker">
                    <label class="file-input">
                        <span class="file-select">
                            <x-admin-icon name="upload" />
                            {{ $saved ? 'ប្ដូររូបថត' : 'ជ្រើសរូបថត' }}
                            <input type="file" name="{{ $prefix }}[file]" @if($saved) data-replace @endif
                                accept="image/jpeg,image/png,image/webp">
                        </span>
                    </label>
                    <span data-photo-name role="status"></span>
                    <button type="button" data-clear-photo hidden>បោះបង់</button>
                </div>
                <label>អត្ថបទពិពណ៌នារូបភាព
                    <input name="{{ $prefix }}[alt]" maxlength="255" value="{{ $row['alt'] ?? '' }}" placeholder="ឧ. កេសម៉ាយូណេសបន្ទាយឆ្មារ">
                </label>
            </div>
        </div>
    @else
        <div class="pack-fields">
            <label>{{ __('admin.packs.label') }}
                <input name="{{ $prefix }}[label]" value="{{ $row['label'] ?? '' }}" maxlength="255" placeholder="ឧ. ម៉ាយូណេសកញ្ចប់">
            </label>
            <label>{{ __('admin.packs.amount') }}
                <input name="{{ $prefix }}[amount]" value="{{ $amount }}" type="number" inputmode="decimal"
                    min="0.001" max="999999999" step="0.001" placeholder="860" data-amount>
            </label>
            <label>{{ __('admin.packs.unit') }}
                <input name="{{ $prefix }}[unit]" value="{{ $row['unit'] ?? '' }}" list="pack-units" maxlength="30" placeholder="ក្រាម" data-unit>
            </label>
            <label>{{ __('admin.packs.units_per_case') }}
                <input name="{{ $prefix }}[units_per_case]" value="{{ $row['units_per_case'] ?? '' }}" type="number"
                    min="1" max="999999" inputmode="numeric" placeholder="10" data-case>
            </label>
        </div>
        <output class="pack-summary" hidden></output>
        <p class="pack-warning" hidden>កេសនេះអាចស្ទួននឹងជួរផ្សេង។ បើជាកេសដូចគ្នា សូមរក្សាតែជួរដែលមានទំហំកញ្ចប់ និងចំនួនកញ្ចប់ក្នុងមួយកេស។</p>
    @endif
    @foreach(Arr::flatten($errors->get($group.'.'.$index.'.*')) as $message)
        <p class="file-warning">{{ $message }}</p>
    @endforeach
</fieldset>
