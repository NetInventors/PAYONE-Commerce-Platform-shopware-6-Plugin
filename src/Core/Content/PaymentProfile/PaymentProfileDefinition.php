<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Content\PaymentProfile;

use Shopware\Core\Checkout\Payment\PaymentMethodDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

final class PaymentProfileDefinition extends EntityDefinition
{
    final public const ENTITY_NAME = 'payone_commerce_platform_payment_profile';

    #[\Override]
    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    #[\Override]
    public function getEntityClass(): string
    {
        return PaymentProfileEntity::class;
    }

    #[\Override]
    public function getCollectionClass(): string
    {
        return PaymentProfileCollection::class;
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function getDefaults(): array
    {
        $data = parent::getDefaults();

        $data['active']               = true;
        $data['authorizationMethod']  = 'inherit';
        $data['merchantId']           = 'inherit';
        $data['apiKey']               = 'inherit';
        $data['apiSecret']            = 'inherit';
        $data['testApiKey']           = 'inherit';
        $data['testApiSecret']        = 'inherit';
        $data['statusAppointed']      = 'inherit';
        $data['statusCapture']        = 'inherit';
        $data['statusPartialCapture'] = 'inherit';
        $data['statusPaid']           = 'inherit';
        $data['statusUnderpaid']      = 'inherit';
        $data['statusCancelation']    = 'inherit';
        $data['statusRefund']         = 'inherit';
        $data['statusPartialRefund']  = 'inherit';
        $data['statusDebit']          = 'inherit';
        $data['statusReminder']       = 'inherit';
        $data['statusVauthorization'] = 'inherit';
        $data['statusVsettlement']    = 'inherit';
        $data['statusTransfer']       = 'inherit';
        $data['statusInvoice']        = 'inherit';
        $data['statusFailed']         = 'inherit';

        return $data;
    }

    #[\Override]
    protected function defineFields(): FieldCollection
    {
        return new FieldCollection(
            [
                (new IdField('id', 'id'))->addFlags(
                    new PrimaryKey(),
                    new Required(),
                ),

                (new FkField(
                    'payment_method_id',
                    'paymentMethodId',
                    PaymentMethodDefinition::class,
                ))->addFlags(new Required()),
                new ManyToOneAssociationField(
                    'paymentMethod',
                    'payment_method_id',
                    PaymentMethodDefinition::class,
                    'id',
                    false,
                ),

                new FkField(
                    'sales_channel_id',
                    'salesChannelId',
                    SalesChannelDefinition::class,
                ),
                new ManyToOneAssociationField(
                    'salesChannel',
                    'sales_channel_id',
                    SalesChannelDefinition::class,
                    'id',
                    false,
                ),

                (new StringField('technical_name', 'technicalName'))->addFlags(new Required()),
                new BoolField('active', 'active'),
                new StringField('authorization_method', 'authorizationMethod', 32),
                new BoolField('provide_narrative_text', 'provideNarrativeText'),

                new StringField('merchant_id', 'merchantId'),
                new StringField('api_key', 'apiKey'),
                new StringField('api_secret', 'apiSecret'),
                new StringField('test_api_key', 'testApiKey'),
                new StringField('test_api_secret', 'testApiSecret'),

                new StringField('status_appointed', 'statusAppointed'),
                new StringField('status_capture', 'statusCapture'),
                new StringField('status_partial_capture', 'statusPartialCapture'),
                new StringField('status_paid', 'statusPaid'),
                new StringField('status_underpaid', 'statusUnderpaid'),
                new StringField('status_cancelation', 'statusCancelation'),
                new StringField('status_refund', 'statusRefund'),
                new StringField('status_partial_refund', 'statusPartialRefund'),
                new StringField('status_debit', 'statusDebit'),
                new StringField('status_reminder', 'statusReminder'),
                new StringField('status_vauthorization', 'statusVauthorization'),
                new StringField('status_vsettlement', 'statusVsettlement'),
                new StringField('status_transfer', 'statusTransfer'),
                new StringField('status_invoice', 'statusInvoice'),
                new StringField('status_failed', 'statusFailed'),

                new JsonField('extra_config', 'extraConfig'),
            ],
        );
    }
}
