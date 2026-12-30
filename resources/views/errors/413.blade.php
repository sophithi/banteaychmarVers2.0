<!doctype html>
<html lang="km">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ឯកសារធំពេក · BANTEAYCHMAR</title>
    @if(Vite::isRunningHot() || Vite::manifestHash())
        @vite('resources/css/app.css')
    @else
        <style>
            body { margin: 0; padding: 5vh 16px; background: #f4f6fb; color: #152b55; font: 16px/1.8 sans-serif; }
            .panel { margin: auto; max-width: 420px; background: white; padding: 24px; border-radius: 16px; }
            h1 { font-size: 24px; margin-top: 0; }
            .button { display: inline-block; padding: 10px 16px; background: #102665; color: white; border-radius: 10px; text-decoration: none; }
        </style>
    @endif
</head>

<body class="admin">
    @php
        // PHP's request size check runs before Laravel has resolved the route.
        $editor = null;
        if (request()->isMethod('POST') && preg_match('~^admin/([a-z]+)/save(?:/([0-9]+))?$~D', request()->path(), $matches)) {
            $section = $matches[1];
            $id = $matches[2] ?? null;
            $model = App\Http\Controllers\AdminController::SECTIONS[$section] ?? null;
            if ($model && ($id === null || $model !== App\Models\SiteSetting::class)) {
                $editor = route('admin.edit', [$section, $id]);
            }
        }
    @endphp
    <main class="wrap section">
        <div class="panel login">
            <h1>ឯកសារធំពេក</h1>
            <p>ទិន្នន័យដែលបានផ្ញើលើសទំហំដែលម៉ាស៊ីនមេអនុញ្ញាត។ ការកែប្រែរបស់អ្នកមិនទាន់បានរក្សាទុកទេ។</p>
            @if($editor && in_array($section, ['production', 'video'], true))
                <p>សូមបើក JavaScript រួចត្រឡប់ទៅទម្រង់ ហើយជ្រើសរើសវីដេអូម្ដងទៀត។ អ្នកអាចបង្ហោះវីដេអូ MP4 ឬ WebM ទំហំរហូតដល់
                    {{ App\Support\VideoUpload::MAX_MB }} MB។</p>
                @if($section === 'production')
                    <p>រូបថត ឬរូបគម្របវីដេអូត្រូវមានទំហំមិនលើសពី 5 MB។</p>
                @endif
            @elseif($editor && $section === 'products')
                <p>សូមជ្រើសរើសរូបភាពដែលមានទំហំមិនលើសពី 5 MB ក្នុងមួយរូប ឬបង្ហោះម្ដងពីរបីរូប។</p>
            @else
                <p>សូមជ្រើសរើសឯកសារដែលមានទំហំតូចជាងនេះ រួចព្យាយាមម្ដងទៀត។</p>
            @endif
            @if($editor)
                <a class="button" href="{{ $editor }}">ត្រឡប់ទៅទម្រង់</a>
            @elseif(request()->is('admin', 'admin/*'))
                <a class="button" href="{{ route('admin.dashboard') }}">ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង</a>
            @else
                <a class="button" href="{{ route('home') }}">ត្រឡប់ទៅទំព័រដើម</a>
            @endif
        </div>
    </main>
</body>

</html>
