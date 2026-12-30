@foreach(['images' => 'រូបភាពផលិតផល', 'packs' => 'ទំហំកញ្ចប់ និងចំនួនក្នុងមួយកេស'] as $group => $heading)
    <h2 id="product-{{ $group }}">{{ $heading }}</h2>
    @if($group === 'images')
        <p class="section-purpose">រូបទីមួយជារូបគម្របផលិតផល។ ជ្រើស JPEG, PNG ឬ WebP មិនលើសពី 5 MB ក្នុងមួយរូប។</p>
        @if($errors->any())
            <p class="file-warning">បើបានជ្រើសរូបថតថ្មី សូមជ្រើសម្ដងទៀតមុនពេលរក្សាទុក។</p>
        @endif
    @else
        <p class="section-purpose">ទំហំកញ្ចប់មួយប្រើតែមួយជួរ។ បញ្ចូលទម្ងន់ ឬចំណុះនៃកញ្ចប់មួយ និងចំនួនកញ្ចប់ក្នុងមួយកេស។</p>
        <datalist id="pack-units">
            @foreach(['ក្រាម', 'គីឡូក្រាម', 'មីលីលីត្រ', 'លីត្រ'] as $unit)
                <option value="{{ $unit }}"></option>
            @endforeach
        </datalist>
    @endif
    @php($rows = old($group, $item->$group->toArray() ?: [[]]))
    <div class="product-rows" id="{{ $group }}">
        @foreach($rows as $index => $row)
            @include('admin.partials.product-row')
        @endforeach
    </div>
    <template id="{{ $group }}-template">
        @include('admin.partials.product-row', ['index' => 'ROW_INDEX', 'row' => []])
    </template>
    <button class="add" type="button" data-add="{{ $group }}">
        <x-admin-icon name="plus" />
        {{ $group === 'images' ? 'បន្ថែមរូបថត' : 'បន្ថែមទំហំកញ្ចប់ផ្សេងទៀត' }}
    </button>
@endforeach
