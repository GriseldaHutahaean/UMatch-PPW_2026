@extends('layouts.customer')

@section('page-title', 'Chat Pesanan #'.$order->order_id.' | UMatch')

@section('customer-content')
    <x-order-chat-panel
        :order="$order"
        :messages="$messages"
        :counterpart="$order->umkmProfile?->nama_usaha ?? 'UMKM'"
        store-route="customer.orders.chat.store"
        :back-url="route('customer.orders.show', $order)"
    />
@endsection
