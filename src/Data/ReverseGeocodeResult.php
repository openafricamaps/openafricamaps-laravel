<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Data;

/** What is at a point. */
final readonly class ReverseGeocodeResult extends Data
{
    public CountryRef $country;

    /**
     * From the widest area to the deepest one.
     *
     * @var list<Area>
     */
    public array $breadcrumb;

    public ?LocalityRef $locality;

    /** Best-known place within 500 m. */
    public ?Landmark $landmark;

    /** Spoken-style address, e.g. "À 40 m au nord de Pharmacie X, Bolibana, Bamako". */
    public string $humanAddress;

    public PlusCodePair $plusCode;

    /** `POLYGON`, `VORONOI` or `NEAREST`: how the locality was found. */
    public string $resolution;

    /** Only with `detail: 'address'`; null when no street is known nearby. */
    public ?StreetAddress $address;

    /** {@inheritDoc} */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $fields = new Fields($raw);
        $this->country = $fields->one('country', CountryRef::class);
        $this->breadcrumb = $fields->list('breadcrumb', Area::class);
        $this->locality = $fields->maybe('locality', LocalityRef::class);
        $this->landmark = $fields->maybe('landmark', Landmark::class);
        $this->humanAddress = $fields->string('humanAddress');
        $this->plusCode = $fields->one('plusCode', PlusCodePair::class);
        $this->resolution = $fields->string('resolution');
        $this->address = $fields->maybe('address', StreetAddress::class);
    }
}
