@extends('errors.layout')

@section('eyebrow', 'Rate limit')
@section('code', '429')
@section('title', 'Too many requests')
@section('message', 'You have made too many requests in a short period. Please wait a few minutes before trying again.')
