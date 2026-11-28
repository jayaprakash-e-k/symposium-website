@extends('mail.layout')

@section('title', $subjectLine)
@section('preheader', $preheader)

@section('content')
    {{-- Sanitised template HTML; variable values were escaped by App\Services\Mail\TemplateRenderer. --}}
    {!! $bodyHtml !!}
@endsection
