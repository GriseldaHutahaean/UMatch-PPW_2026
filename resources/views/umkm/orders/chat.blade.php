@extends('layouts.umkm')

@section('title', 'Chat Pesanan #'.$order->order_id.' | UMatch')

@section('content')
    <x-order-chat-panel
        :order="$order"
        :messages="$messages"
        :counterpart="$order->customerProfile?->user?->nama ?? 'Customer'"
        store-route="umkm.orders.chat.store"
        :back-url="route('umkm.order-chats.index')"
    />
@endsection
