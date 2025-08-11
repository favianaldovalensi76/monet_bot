<?php

// config/witel.php

return [
    /*
    |--------------------------------------------------------------------------
    | Peta Penugasan Teknisi Berdasarkan Kode Lokasi/STO
    |--------------------------------------------------------------------------
    |
    | Array ini digunakan oleh MonetController untuk menugaskan teknisi
    | secara otomatis. Memisahkannya ke file config memudahkan pengelolaan
    | tanpa harus mengubah kode controller.
    |
    */
    'assignment_map' => [
        'GOM' => ['team' => '@ridwan_ds @deniuwouwooo @Mufti135', 'area' => 'KEBUMEN'],
        'KAK' => ['team' => '@ridwan_ds @deniuwouwooo @Mufti135', 'area' => 'KEBUMEN'],
        'KBM' => ['team' => '@ridwan_ds @deniuwouwooo @Mufti135', 'area' => 'KEBUMEN'],
        'KTW' => ['team' => '@ridwan_ds @deniuwouwooo @Mufti135', 'area' => 'KEBUMEN'],
        'MGE' => ['team' => '@tegarhuda @Hamba_Alloh_Yang_Dhoif @mas_sondol', 'area' => 'MAGELANG'],
        'MTY' => ['team' => '@tegarhuda @Hamba_Alloh_Yang_Dhoif @mas_sondol', 'area' => 'MAGELANG'],
        'SWT' => ['team' => '@candranaresh @ratno135 @milkasekaralea', 'area' => 'MUNTILAN'],
        'MUN' => ['team' => '@candranaresh @ratno135 @milkasekaralea', 'area' => 'MUNTILAN'],
        'MNK' => ['team' => '@candranaresh @ratno135 @milkasekaralea', 'area' => 'MUNTILAN'],
        'PWJ' => ['team' => '@candranaresh @Cilapop @ilhamjatisatria', 'area' => 'PWREJO'],
        'KTA' => ['team' => '@candranaresh @Cilapop @ilhamjatisatria', 'area' => 'PWREJO'],
        'TEM' => ['team' => '@ian_90 @andiwk @PERTAMINA_DEX', 'area' => 'TMNGGUNG'],
        'PRN' => ['team' => '@ian_90 @andiwk @PERTAMINA_DEX', 'area' => 'TMNGGUNG'],
    ],
];