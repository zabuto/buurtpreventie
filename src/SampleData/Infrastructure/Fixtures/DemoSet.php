<?php

declare(strict_types=1);

namespace App\SampleData\Infrastructure\Fixtures;

use App\Settings\UseCase\ChangeSettings\ChangeSettings;
use App\Shared\Domain\Role;
use DateTimeImmutable;
use LogicException;
use Override;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * A made-up neighbourhood watch that looks in use, with a name, colours, logo and contact of its own: twenty members,
 * rounds from three months back to six weeks ahead, mostly in the evening, more than a quarter without a buddy, a few
 * full ones, reports with now and then an incident, and a member erased after walking, so the history shows how an
 * erased member looks. A fixed seed gives the same people and pattern on every load; only the dates follow today.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
final readonly class DemoSet implements FixtureSet
{
    private const int SEED = 20_261_115;

    /** Green and amber, each above the contrast its role needs against the light and the dark background. */
    private const string PRIMARY = '#2f6b3a';
    private const string ACCENT = '#a14f00';
    private const string PRIMARY_DARK = '#9ad3a5';
    private const string ACCENT_DARK = '#f0a04b';

    /**
     * The coordinator, who walks too: name, display name and e-mail address. A display name is the first name, with
     * an initial only where two share it, as in a group this size.
     *
     * @var array{string, string, string}
     */
    private const array COORDINATOR = ['Fatima el Amrani', 'Fatima', 'fatima.elamrani'];

    private const string COORDINATOR_PHONE = '06 0000 0010';

    /** @var list<array{string, string, string}> */
    private const array WALKERS = [
        ['Jan Bakker',     'Jan B.',  'jan.bakker'],
        ['Jan Hendriks',   'Jan H.',  'jan.hendriks'],
        ['Sanne de Vries', 'Sanne',   'sanne.devries'],
        ['Priya Sharma',   'Priya',   'priya.sharma'],
        ['Anouk Mulder',   'Anouk',   'anouk.mulder'],
        ['Mehmet Yılmaz',  'Mehmet',  'mehmet.yilmaz'],
        ['Els van Dijk',   'Els',     'els.vandijk'],
        ['Łukasz Wójcik',  'Łukasz',  'lukasz.wojcik'],
        ['Lotte Bos',      'Lotte',   'lotte.bos'],
        ['Kerwin Esajas',  'Kerwin',  'kerwin.esajas'],
        ['Gülşen Öztürk',  'Gülşen',  'gulsen.ozturk'],
        ['Şükrü Doğan',    'Şükrü',   'sukru.dogan'],
        ['Marieke Peters', 'Marieke', 'marieke.peters'],
        ['Yıldız Kaya',    'Yıldız',  'yildiz.kaya'],
        ['Zoë Hoekstra',   'Zoë',     'zoe.hoekstra'],
        ['Willem Dekker',  'Willem',  'willem.dekker'],
        ['Yara Brouwer',   'Yara',    'yara.brouwer'],
    ];

    /**
     * Priya reads the rounds into a phone agenda and signs up from it, with the token the load shows; the admin picked
     * Priya for MCP with every role.
     */
    private const string USES_THE_API = 'priya.sharma';

    /**
     * Who logs in with the sample password besides the admin, analyst and coordinator: a walker who shares a first
     * name, one who uses the API, and one who stopped, whose login is refused.
     *
     * @var list<string>
     */
    private const array WITH_PASSWORD = ['jan.bakker', self::USES_THE_API, self::STOPPED];

    /** Willem stopped walking; deactivation withdraws Willem from the rounds ahead. */
    private const string STOPPED = 'willem.dekker';

    /** Yara moved away and asked to be erased; their rounds stay in the history under "erased member". */
    private const string ERASED = 'yara.brouwer';

    public function __construct(
        private MemberSteps $members,
        private PatrolSteps $patrol,
        private DemoRounds $rounds,
        private SettingsSteps $settings,
    ) {
    }

    #[Override]
    public function name(): string
    {
        return 'demo';
    }

    #[Override]
    public function load(DateTimeImmutable $now): array
    {
        $random = new Randomizer(new Mt19937(self::SEED));
        $start = SampleCalendar::day($now, DemoRounds::FIRST_DAY - 30, '09:00');

        $admin = $this->members->firstAdmin($start, new SampleProfile(SampleProfile::FIRST_ADMIN_EMAIL, 'Ingrid de Boer', 'Ingrid', '06 0000 0001'));
        $analyst = $this->members->add(
            $admin,
            $start,
            new SampleProfile('thomas.visser@example.org', 'Thomas Visser', 'Thomas', '06 0000 0002', [Role::Analyst]),
        );
        $this->members->giveSamplePassword($analyst, $start);
        $people = $this->walkers($random, $admin, $start);
        $this->brand($admin, $start);
        $neighbourhood = new Neighbourhood(
            $people['coordinator'],
            $people['walkers'],
            [
                $this->patrol->meetingPoint($admin, $start, 'Buurthuis De Kern'),
                $this->patrol->meetingPoint($admin, $start, 'Speeltuin Lindelaan'),
                $this->patrol->meetingPoint($admin, $start, 'Hoek Molenweg en Schoolstraat'),
            ],
            $this->patrol->standardOutcomes($admin, $start),
        );

        $this->rounds->play($random, $now, $neighbourhood);

        $this->members->deactivate($admin, $people['stopped'], $now->modify('-5 minutes'));
        $this->members->erase($admin, $people['erased'], $now->modify('-4 minutes'));

        $this->members->allowMcp($admin, $people['usesTheApi'], $start->modify('+1 day'));
        $secret = $this->members->giveApiAccess(
            $people['usesTheApi'],
            $start->modify('+1 day'),
            'Agenda en aanmelden op mijn telefoon',
            ['read', 'write'],
            $now->modify('+90 days'),
        );

        return [\sprintf('The API token of %s@example.org, for read and write, valid 90 days: %s', self::USES_THE_API, $secret)];
    }

    /**
     * The coordinator is the contact members reach, with the address and number they have as a member.
     */
    private function brand(SampleMember $admin, DateTimeImmutable $at): void
    {
        [$name, , $address] = self::COORDINATOR;
        $this->settings->change($admin, $at, new ChangeSettings(
            associationName: 'Buurtpreventie Voorbeeldwijk',
            associationShortName: 'Voorbeeldwijk',
            primaryColor: self::PRIMARY,
            accentColor: self::ACCENT,
            primaryDarkColor: self::PRIMARY_DARK,
            accentDarkColor: self::ACCENT_DARK,
            contactName: $name,
            contactEmail: $address . '@example.org',
            contactPhone: self::COORDINATOR_PHONE,
        ));
        $brand = new SampleBrand(self::PRIMARY, self::ACCENT);
        $this->settings->upload($admin, $at, 'logo', $brand->logo());
        $this->settings->upload($admin, $at, 'icon', $brand->icon());
    }

    /**
     * @return array{
     *     coordinator: SampleMember,
     *     walkers: list<SampleMember>,
     *     stopped: SampleMember,
     *     erased: SampleMember,
     *     usesTheApi: SampleMember,
     * }
     */
    private function walkers(Randomizer $random, SampleMember $admin, DateTimeImmutable $at): array
    {
        [$name, $displayName, $address] = self::COORDINATOR;
        $coordinator = $this->walker(
            $random,
            $admin,
            $at,
            new SampleProfile(
                $address . '@example.org',
                $name,
                $displayName,
                self::COORDINATOR_PHONE,
                [
                    Role::Walker,
                    Role::Coordinator,
                ],
            ),
        );

        $this->members->giveSamplePassword($coordinator, $at);
        $walkers = [$coordinator];
        $stopped = null;
        $erased = null;
        $usesTheApi = null;
        foreach (self::WALKERS as $index => [$name, $displayName, $address]) {
            $walker = $this->walker(
                $random,
                $admin,
                $at,
                new SampleProfile($address . '@example.org', $name, $displayName, \sprintf('06 0000 %04d', $index + 11)),
            );
            if (\in_array($address, self::WITH_PASSWORD, strict: true)) {
                $this->members->giveSamplePassword($walker, $at);
            }
            if (self::USES_THE_API === $address) {
                $usesTheApi = $walker;
            }
            if (self::STOPPED === $address) {
                $stopped = $walker;
            }
            if (self::ERASED === $address) {
                $erased = $walker;
            }
            $walkers[] = $walker;
        }

        return [
            'coordinator' => $coordinator,
            'walkers' => $walkers,
            'stopped' => $stopped ?? throw new LogicException('The walker who stopped is missing from the list.'),
            'erased' => $erased ?? throw new LogicException('The walker to erase is missing from the list.'),
            'usesTheApi' => $usesTheApi ?? throw new LogicException('The walker who uses the API is missing from the list.'),
        ];
    }

    /**
     * About half share their contact details and a third hear about rounds that seek a buddy.
     */
    private function walker(Randomizer $random, SampleMember $admin, DateTimeImmutable $at, SampleProfile $profile): SampleMember
    {
        $walker = $this->members->add($admin, $at, $profile);
        if ($random->getInt(0, 1) === 1) {
            $this->members->consentToContactShare($walker, $at);
        }
        if ($random->getInt(0, 2) === 0) {
            $this->members->notifyAboutOpenRounds($walker, $at);
        }

        return $walker;
    }
}
