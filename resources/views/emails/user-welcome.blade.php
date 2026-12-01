@extends('emails.layouts.layout')

@section('title', 'Welcome')

@section('content')
<h2>Hello {{ $name }},</h2>

<p>Your account has been created on {{ config('app.name') }}. Use the details below to log in.</p>

<table cellpadding="6" cellspacing="0" style="margin:16px 0;">
    <tr>
        <td><strong>User Code:</strong></td>
        <td>{{ $code }}</td>
    </tr>
    <tr>
        <td><strong>Email:</strong></td>
        <td>{{ $email }}</td>
    </tr>
    <tr>
        <td><strong>Password:</strong></td>
        <td>{{ $password }}</td>
    </tr>
    <tr>
        <td><strong>Role:</strong></td>
        <td>{{ $role }}</td>
    </tr>
</table>

<p>For security, please change your password after your first login.</p>

<p>Thanks,<br>{{ config('app.name') }} Team</p>
@endsection