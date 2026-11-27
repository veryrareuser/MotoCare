<?php

return [

    'customer' => [
        ['section' => 'Menu', 'label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'dashboard'],
        ['label' => 'Kendaraan Saya', 'route' => 'motorcycles.index', 'active' => 'motorcycles.*', 'icon' => 'motorcycle'],
        ['label' => 'Booking Servis', 'route' => 'bookings.index', 'active' => 'bookings.*', 'icon' => 'calendar'],
        ['label' => 'Invoice Saya', 'route' => 'invoices.index', 'active' => 'invoices.*', 'icon' => 'cash'],
        ['label' => 'Tracking Servis', 'route' => 'tracking.index', 'active' => 'tracking.*', 'icon' => 'history'],
        ['label' => 'Katalog Sparepart', 'route' => 'spareparts.index', 'active' => 'spareparts.*', 'icon' => 'box'],
        ['label' => 'Riwayat Servis', 'route' => 'service-history.index', 'active' => 'service-history.*', 'icon' => 'clock'],
        ['label' => 'Pengingat', 'route' => 'reminders.index', 'active' => 'reminders.*', 'icon' => 'bell'],
        ['label' => 'Profil', 'route' => 'profile.edit', 'icon' => 'user'],
    ],

    'admin' => [
        ['section' => 'Menu', 'label' => 'Dashboard', 'route' => 'staff.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Antrean & Booking', 'route' => 'staff.bookings.index', 'active' => 'staff.bookings.*', 'icon' => 'clipboard'],
        ['label' => 'Pelanggan', 'route' => 'staff.customers.index', 'active' => 'staff.customers.*', 'icon' => 'users'],
        ['section' => 'Operasional', 'label' => 'Work Order', 'route' => 'staff.service-orders.index', 'active' => 'staff.service-orders.*', 'icon' => 'wrench'],
        ['label' => 'Layanan', 'route' => 'staff.services.index', 'active' => 'staff.services.*', 'icon' => 'check'],
        ['label' => 'Sparepart', 'route' => 'staff.spareparts.index', 'active' => 'staff.spareparts.*', 'icon' => 'box'],
        ['label' => 'Pengingat', 'route' => 'staff.reminders.index', 'active' => 'staff.reminders.*', 'icon' => 'bell'],
        ['section' => 'Keuangan', 'label' => 'Invoice', 'route' => 'staff.invoices.index', 'active' => 'staff.invoices.*', 'icon' => 'cash'],
        ['section' => 'Pengaturan', 'label' => 'Akun Staf', 'route' => 'staff.accounts.index', 'active' => 'staff.accounts.*', 'icon' => 'shield'],
        ['label' => 'Profil', 'route' => 'profile.edit', 'icon' => 'user'],
    ],

    'mechanic' => [
        ['section' => 'Menu', 'label' => 'Dashboard', 'route' => 'staff.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Antrean', 'route' => 'staff.bookings.index', 'active' => 'staff.bookings.*', 'icon' => 'clipboard'],
        ['label' => 'Tugas Saya', 'route' => 'staff.service-orders.index', 'active' => 'staff.service-orders.*', 'icon' => 'wrench'],
        ['label' => 'Riwayat Pengerjaan', 'route' => 'staff.mechanic-history', 'active' => 'staff.mechanic-history', 'icon' => 'history'],
        ['label' => 'Sparepart', 'route' => 'staff.spareparts.index', 'active' => 'staff.spareparts.*', 'icon' => 'box'],
        ['label' => 'Profil', 'route' => 'profile.edit', 'icon' => 'user'],
    ],

    'inventory_staff' => [
        ['section' => 'Menu', 'label' => 'Dashboard', 'route' => 'staff.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Sparepart', 'route' => 'staff.spareparts.index', 'active' => 'staff.spareparts.*', 'icon' => 'box'],
        ['section' => 'Stok', 'label' => 'Stok Masuk', 'route' => 'staff.stock-in.create', 'active' => 'staff.stock-in.*', 'icon' => 'plus'],
        ['label' => 'Pergerakan Stok', 'route' => 'staff.stock-movements.index', 'active' => 'staff.stock-movements.*', 'icon' => 'history'],
        ['label' => 'Profil', 'route' => 'profile.edit', 'icon' => 'user'],
    ],

    'cashier' => [
        ['section' => 'Menu', 'label' => 'Dashboard', 'route' => 'staff.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Antrean', 'route' => 'staff.bookings.index', 'active' => 'staff.bookings.*', 'icon' => 'clipboard'],
        ['label' => 'Work Order', 'route' => 'staff.service-orders.index', 'active' => 'staff.service-orders.*', 'icon' => 'wrench'],
        ['label' => 'Invoice', 'route' => 'staff.invoices.index', 'active' => 'staff.invoices.*', 'icon' => 'cash'],
        ['label' => 'Profil', 'route' => 'profile.edit', 'icon' => 'user'],
    ],

    'owner' => [
        ['section' => 'Menu', 'label' => 'Dashboard', 'route' => 'staff.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Antrean', 'route' => 'staff.bookings.index', 'active' => 'staff.bookings.*', 'icon' => 'clipboard'],
        ['label' => 'Invoice', 'route' => 'staff.invoices.index', 'active' => 'staff.invoices.*', 'icon' => 'cash'],
        ['label' => 'Laporan', 'route' => 'staff.reports.index', 'active' => 'staff.reports.*', 'icon' => 'chart'],
        ['section' => 'Data', 'label' => 'Pelanggan', 'route' => 'staff.customers.index', 'active' => 'staff.customers.*', 'icon' => 'users'],
        ['label' => 'Servis', 'route' => 'staff.service-orders.index', 'active' => 'staff.service-orders.*', 'icon' => 'wrench'],
        ['label' => 'Layanan', 'route' => 'staff.services.index', 'active' => 'staff.services.*', 'icon' => 'check'],
        ['label' => 'Sparepart', 'route' => 'staff.spareparts.index', 'active' => 'staff.spareparts.*', 'icon' => 'box'],
        ['label' => 'Pengingat', 'route' => 'staff.reminders.index', 'active' => 'staff.reminders.*', 'icon' => 'bell'],
        ['label' => 'Akun Staf', 'route' => 'staff.accounts.index', 'active' => 'staff.accounts.*', 'icon' => 'shield'],
        ['label' => 'Profil', 'route' => 'profile.edit', 'icon' => 'user'],
    ],

];
