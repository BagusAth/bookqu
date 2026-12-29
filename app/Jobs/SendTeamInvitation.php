<?php

namespace App\Jobs;

use App\Actions\Team\ManageTeam;
use App\Domain\Team\TenantPermission;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Letter;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class SendTeamInvitation implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(private int $invitationId, private string $credential) {}

    public function handle(ManageTeam $team): void
    {
        try {
            $invite = $team->resolve($this->credential);
        } catch (NotFoundHttpException) {
            return;
        }
        if ((int) $invite->id !== $this->invitationId) {
            return;
        }

        $mailer = (string) config('mail.default');
        if (in_array(config('mail.mailers.'.$mailer.'.transport'), ['log', 'failover', 'roundrobin'], true)) {
            throw new \RuntimeException('Team invitations require a non-logging mail transport.');
        }

        $link = rtrim((string) config('app.url'), '/').route('team-invitation.show', absolute: false).'#'.$this->credential;
        $business = (string) Tenant::whereKey($invite->idtenant)->value('namabisnis');
        $letter = Letter::fromBookQu('Bergabung dengan tim '.$business)
            ->preheader(User::whereKey($invite->invited_by)->value('namalengkap').' mengundang Anda sebagai '.TenantPermission::label((string) $invite->role))
            ->badge($business)
            ->title('Anda diundang ke '.$business, User::whereKey($invite->invited_by)->value('namalengkap').' mengundang Anda membantu di BookQu.')
            ->facts([
                'Peran' => TenantPermission::label((string) $invite->role),
                'Berlaku sampai' => Carbon::parse($invite->expires_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H.i').' WIB',
            ])
            ->action('Terima undangan', $link)
            ->footer('Tidak mengenal bisnis ini? Abaikan email ini.')
            ->withFallbackLink();
        Mail::send(Letter::VIEWS, $letter->viewData(), function ($message) use ($invite, $letter): void {
            $message->to((string) $invite->email)->subject($letter->subject);
        });
    }
}
