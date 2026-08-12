<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionExpiryNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $daysLeft;

    /**
     * Create a new message instance.
     */
    public function __construct($user, $daysLeft)
    {
        $this->user = $user;
        $this->daysLeft = $daysLeft;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = 'Action Required: Your Subscription';
        if ($this->daysLeft == 0) $subject = 'Your Subscription has Expired';
        elseif ($this->daysLeft == 1) $subject = 'Urgent: Subscription expires in 24 hours';
        else $subject = "Friendly Reminder: Subscription expires in {$this->daysLeft} days";

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.subscription_expiry',
            with: [
                'name' => $this->user->name,
                'days' => $this->daysLeft
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
