<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Show Logs</title>
</head>
<body>

<h1>Logs in {{ $path }}</h1>

@foreach($directories as $directory)
    <div>
        <strong>{{ $directory }}</strong> - <a href="{{ url('/show-logs/' . $path . '/' . $directory) }}">Open</a>
    </div>
@endforeach

@foreach($files as $file)
    <div>
        {{ $file }} - <a href="{{ url('/read-log/' . $path . '/' . $file) }}">Read</a>
    </div>
@endforeach

</body>
</html>
