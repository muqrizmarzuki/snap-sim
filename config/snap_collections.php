<?php

return [
    [
        'name' => 'Access Token',
        'endpoints' => [
            [
                'name' => 'Generate B2B Token',
                'path' => '/{version}/access-token/b2b',
                'service_code' => null,
                'default_signature_type' => 'asymmetric',
                'params' => [
                    ['key' => 'grantType', 'label' => 'Grant Type', 'type' => 'string', 'default' => 'client_credentials', 'required' => true],
                ],
            ],
        ],
    ],
    [
        'name' => 'QR',
        'endpoints' => [
            [
                'name' => 'Generate QR',
                'path' => '/{version}/qr/qr-mpm-generate',
                'service_code' => 47,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',    'type' => 'string', 'default' => '',          'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',  'type' => 'string', 'default' => '',          'required' => true],
                    ['key' => 'amount.value',               'label' => 'Amount Value',          'type' => 'string', 'default' => '10000.00',  'required' => true],
                    ['key' => 'amount.currency',            'label' => 'Currency',              'type' => 'string', 'default' => 'IDR',       'required' => true],
                    ['key' => 'feeType',                    'label' => 'Fee Type',              'type' => 'string', 'default' => 'OUR',       'required' => false],
                    ['key' => 'additionalInfo.paymentType', 'label' => 'Payment Type',          'type' => 'string', 'default' => 'DYNAMIC',   'required' => false],
                ],
            ],
            [
                'name' => 'Query QR',
                'path' => '/{version}/qr/qr-mpm-query',
                'service_code' => 51,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',        'label' => 'Partner Service ID',          'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',       'label' => 'Partner Reference No',        'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'originalPartnerReferenceNo','label' => 'Original Partner Reference', 'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'serviceCode',              'label' => 'Service Code',                'type' => 'string', 'default' => '51', 'required' => true],
                    ['key' => 'transactionDate',          'label' => 'Transaction Date',            'type' => 'string', 'default' => '',  'required' => true],
                ],
            ],
            [
                'name' => 'Refund QR',
                'path' => '/{version}/qr/qr-mpm-refund',
                'service_code' => 78,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',    'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',  'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'originalPartnerReferenceNo', 'label' => 'Original Reference',    'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'refundAmount.value',         'label' => 'Refund Amount',         'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'refundAmount.currency',      'label' => 'Refund Currency',       'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'reason',                     'label' => 'Reason',                'type' => 'string', 'default' => '', 'required' => false],
                ],
            ],
        ],
    ],
    [
        'name' => 'Direct Debit',
        'endpoints' => [
            [
                'name' => 'Payment H2H',
                'path' => '/{version}/debit/payment-host-to-host',
                'service_code' => 54,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',       'label' => 'Partner Service ID',  'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'partnerReferenceNo',      'label' => 'Partner Reference No','type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'bankCardToken',           'label' => 'Bank Card Token',     'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'amount.value',            'label' => 'Amount Value',        'type' => 'string', 'default' => '0.00','required' => true],
                    ['key' => 'amount.currency',         'label' => 'Currency',            'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'remark',                  'label' => 'Remark',              'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'additionalInfo.deviceId', 'label' => 'Device ID',           'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'additionalInfo.channel',  'label' => 'Channel',             'type' => 'string', 'default' => 'app', 'required' => false],
                ],
            ],
            [
                'name' => 'Check Status',
                'path' => '/{version}/debit/status',
                'service_code' => 55,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',         'type' => 'string', 'default' => '',  'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',       'type' => 'string', 'default' => '',  'required' => true],
                    ['key' => 'originalPartnerReferenceNo', 'label' => 'Original Partner Reference', 'type' => 'string', 'default' => '',  'required' => true],
                    ['key' => 'serviceCode',                'label' => 'Service Code',               'type' => 'string', 'default' => '55','required' => true],
                    ['key' => 'transactionDate',            'label' => 'Transaction Date',           'type' => 'string', 'default' => '',  'required' => true],
                ],
            ],
            [
                'name' => 'Refund',
                'path' => '/{version}/debit/refund',
                'service_code' => 58,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',          'label' => 'Partner Service ID',    'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'partnerReferenceNo',         'label' => 'Partner Reference No',  'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'originalPartnerReferenceNo', 'label' => 'Original Reference',    'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'refundAmount.value',         'label' => 'Refund Amount',         'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'refundAmount.currency',      'label' => 'Refund Currency',       'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'reason',                     'label' => 'Reason',                'type' => 'string', 'default' => '',    'required' => false],
                ],
            ],
            [
                'name' => 'Unbinding',
                'path' => '/{version}/debit/unbinding',
                'service_code' => 56,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',   'label' => 'Partner Service ID',  'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',  'label' => 'Partner Reference No','type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'bankCardToken',       'label' => 'Bank Card Token',     'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'chargeToken',         'label' => 'Charge Token',        'type' => 'string', 'default' => '', 'required' => false],
                ],
            ],
        ],
    ],
    [
        'name' => 'Virtual Account',
        'endpoints' => [
            [
                'name' => 'Create VA',
                'path' => '/{version}/transfer-va/create-va',
                'service_code' => 27,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',        'label' => 'Partner Service ID',   'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'partnerReferenceNo',       'label' => 'Partner Reference No', 'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'virtualAccountName',       'label' => 'VA Name',              'type' => 'string', 'default' => '',    'required' => true],
                    ['key' => 'virtualAccountEmail',      'label' => 'VA Email',             'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'virtualAccountPhone',      'label' => 'VA Phone',             'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'totalAmount.value',        'label' => 'Total Amount',         'type' => 'string', 'default' => '0.00','required' => true],
                    ['key' => 'totalAmount.currency',     'label' => 'Currency',             'type' => 'string', 'default' => 'IDR', 'required' => true],
                    ['key' => 'expiredDate',              'label' => 'Expired Date',         'type' => 'string', 'default' => '',    'required' => false],
                    ['key' => 'additionalInfo.channel',   'label' => 'Channel',              'type' => 'string', 'default' => '',    'required' => false],
                ],
            ],
            [
                'name' => 'Check Status VA',
                'path' => '/{version}/transfer-va/status',
                'service_code' => 26,
                'default_signature_type' => 'symmetric',
                'params' => [
                    ['key' => 'partnerServiceId',   'label' => 'Partner Service ID',   'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'partnerReferenceNo',  'label' => 'Partner Reference No', 'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'serviceCode',         'label' => 'Service Code',         'type' => 'string', 'default' => '26', 'required' => true],
                    ['key' => 'virtualAccountNo',    'label' => 'Virtual Account No',   'type' => 'string', 'default' => '', 'required' => true],
                    ['key' => 'inquiryRequestId',    'label' => 'Inquiry Request ID',   'type' => 'string', 'default' => '', 'required' => false],
                ],
            ],
        ],
    ],
];
