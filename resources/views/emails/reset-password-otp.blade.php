@extends('emails.layouts.layout')

@section('title', 'OTP Verification')

@section('content')
<h2>Hello {{ $name }}</h2>

<p>Your verification OTP is:</p>

<h1>{{ $otp }}</h1>

<p>OTP expires in {{ $expiry }} minutes.</p>
@endsection