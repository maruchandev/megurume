@extends('emails.branded')

@section('message')
    <p style="margin: 0; font-size: 16px; line-height: 1.7;">{!! nl2br(e($body)) !!}</p>
@endsection

@section('action-label', 'パスワードを再設定する')

@section('after-action')
    <p style="margin: 20px 0 0; color: #57534e; font-size: 14px; line-height: 1.7;">
        このメールに心当たりがない場合は、管理者にご連絡ください。
    </p>
@endsection
