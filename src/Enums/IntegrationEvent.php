<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Enums;

enum IntegrationEvent: string
{
    case SUBMISSION_CREATED = 'submission.created';
    case SUBMISSION_UPDATED = 'submission.updated';
    case SUBMISSION_DELETED = 'submission.deleted';
    case SUBMISSION_SPAM = 'submission.spam';

    case FORM_PUBLISHED = 'form.published';
    case FORM_UNPUBLISHED = 'form.unpublished';
    case FORM_UPDATED = 'form.updated';
    case FORM_LIMIT_REACHED = 'form.limit_reached';

    case PAYMENT_SUCCEEDED = 'payment.succeeded';
    case PAYMENT_FAILED = 'payment.failed';
    case PAYMENT_REFUNDED = 'payment.refunded';

    public function label(): string
    {
        return match ($this) {
            self::SUBMISSION_CREATED => 'New Submission',
            self::SUBMISSION_UPDATED => 'Submission Updated',
            self::SUBMISSION_DELETED => 'Submission Deleted',
            self::SUBMISSION_SPAM => 'Spam Detected',
            self::FORM_PUBLISHED => 'Form Published',
            self::FORM_UNPUBLISHED => 'Form Unpublished',
            self::FORM_UPDATED => 'Form Updated',
            self::FORM_LIMIT_REACHED => 'Submission Limit Reached',
            self::PAYMENT_SUCCEEDED => 'Payment Successful',
            self::PAYMENT_FAILED => 'Payment Failed',
            self::PAYMENT_REFUNDED => 'Payment Refunded',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SUBMISSION_CREATED => 'Triggered when a new form submission is received',
            self::SUBMISSION_UPDATED => 'Triggered when a submission is modified',
            self::SUBMISSION_DELETED => 'Triggered when a submission is removed',
            self::SUBMISSION_SPAM => 'Triggered when a submission is marked as spam',
            self::FORM_PUBLISHED => 'Triggered when a form is published and made active',
            self::FORM_UNPUBLISHED => 'Triggered when a form is unpublished',
            self::FORM_UPDATED => 'Triggered when form settings or fields change',
            self::FORM_LIMIT_REACHED => 'Triggered when submission limit is reached',
            self::PAYMENT_SUCCEEDED => 'Triggered when a payment is successfully processed',
            self::PAYMENT_FAILED => 'Triggered when a payment fails',
            self::PAYMENT_REFUNDED => 'Triggered when a payment is refunded',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::SUBMISSION_CREATED => 'heroicon-o-document-plus',
            self::SUBMISSION_UPDATED => 'heroicon-o-pencil-square',
            self::SUBMISSION_DELETED => 'heroicon-o-trash',
            self::SUBMISSION_SPAM => 'heroicon-o-shield-exclamation',
            self::FORM_PUBLISHED => 'heroicon-o-globe-alt',
            self::FORM_UNPUBLISHED => 'heroicon-o-eye-slash',
            self::FORM_UPDATED => 'heroicon-o-arrow-path',
            self::FORM_LIMIT_REACHED => 'heroicon-o-exclamation-triangle',
            self::PAYMENT_SUCCEEDED => 'heroicon-o-check-circle',
            self::PAYMENT_FAILED => 'heroicon-o-x-circle',
            self::PAYMENT_REFUNDED => 'heroicon-o-receipt-refund',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SUBMISSION_CREATED => 'success',
            self::SUBMISSION_UPDATED => 'info',
            self::SUBMISSION_DELETED => 'danger',
            self::SUBMISSION_SPAM => 'warning',
            self::FORM_PUBLISHED => 'success',
            self::FORM_UNPUBLISHED => 'gray',
            self::FORM_UPDATED => 'info',
            self::FORM_LIMIT_REACHED => 'warning',
            self::PAYMENT_SUCCEEDED => 'success',
            self::PAYMENT_FAILED => 'danger',
            self::PAYMENT_REFUNDED => 'warning',
        };
    }

    /**
     * @return array<IntegrationEvent>
     */
    public static function webhookEvents(): array
    {
        return [
            self::SUBMISSION_CREATED,
            self::SUBMISSION_UPDATED,
            self::SUBMISSION_DELETED,
            self::FORM_PUBLISHED,
        ];
    }
}
