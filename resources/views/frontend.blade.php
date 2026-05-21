<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Deepay AI 图像平台</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        html, body {
            height: 100%;
        }
        #app {
            height: 100%;
        }
    </style>
</head>
<body>
    <div id="app"></div>
    
    @if(file_exists(public_path('frontend/assets/index.js')))
        <script type="module" src="{{ asset('frontend/assets/index.js') }}"></script>
    @else
        <script>
            console.log('前端未构建，请运行: cd frontend && npm install && npm run build');
            alert('请先构建前端：\n\ncd frontend\nnpm install\nnpm run build');
        </script>
    @endif
</body>
</html>
