<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class RegistrationCollection extends ResourceCollection
{
    /**
     * The resource that this collection collects.
     *
     * @var class-string<RegistrationResource>
     */
    public $collects = RegistrationResource::class;

    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return parent::toArray($request);
    }

    /**
     * Expose the pagination metadata under the JSON:API "meta.pagination" key.
     *
     * @param  array<string, mixed>  $paginated
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'links' => $default['links'],
            'meta' => ['pagination' => $default['meta']],
        ];
    }

    /**
     * Merge the "included" documents of every registration in the collection.
     *
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        $included = [];

        foreach ($this->collection as $resource) {
            /** @var RegistrationResource $resource */
            $data = $resource->with($request);

            foreach ($data['included'] ?? [] as $document) {
                $key = $document['type'].':'.$document['id'];
                $included[$key] = $document;
            }
        }

        return $included === [] ? [] : ['included' => array_values($included)];
    }
}
