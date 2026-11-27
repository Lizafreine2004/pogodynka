<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Service\WeatherUtil;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class WeatherApiController extends AbstractController
{
    #[Route('/api/v1/weather', name: 'app_weather_api', methods: ['GET'])]
    public function index(
        #[MapQueryParameter] ?string $country,
        #[MapQueryParameter] ?string $city,
        #[MapQueryParameter] string $format = 'json',
        #[MapQueryParameter('twig')] bool $twig = false,
        WeatherUtil $util,
    ): Response {
        $format = strtolower($format);

        if (!in_array($format, ['json', 'csv'], true)) {
            return $this->json([
                'error' => 'Unsupported format. Allowed values: json, csv.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $measurements = ($country && $city)
            ? $util->getWeatherForCountryAndCity($country, $city)
            : [];

        if ($twig) {
            if ($format === 'csv') {
                return $this->render('weather_api/index.csv.twig', [
                    'city' => $city,
                    'country' => $country,
                    'measurements' => $measurements,
                ], new Response('', Response::HTTP_OK, [
                    'Content-Type' => 'text/csv; charset=utf-8',
                ]));
            }

            return $this->render('weather_api/index.json.twig', [
                'city' => $city,
                'country' => $country,
                'measurements' => $measurements,
            ], new Response('', Response::HTTP_OK, [
                'Content-Type' => 'application/json; charset=utf-8',
            ]));
        }

        if ($format === 'csv') {
            $lines = [
                'city,country,date,celsius,fahrenheit',
                ...array_map(
                    fn(Measurement $m) => sprintf(
                        '%s,%s,%s,%s,%s',
                        $city,
                        $country,
                        $m->getDate()?->format('Y-m-d') ?? '',
                        $m->getCelsius() ?? '',
                        $m->getFahrenheit() ?? ''
                    ),
                    $measurements
                ),
            ];

            return new Response(
                implode("\n", $lines) . "\n",
                Response::HTTP_OK,
                ['Content-Type' => 'text/csv; charset=utf-8']
            );
        }

        return $this->json([
            'city' => $city,
            'country' => $country,
            'measurements' => array_map(fn(Measurement $m) => [
                'date' => $m->getDate()?->format('Y-m-d'),
                'celsius' => $m->getCelsius(),
                'fahrenheit' => $m->getFahrenheit(),
            ], $measurements),
        ]);
    }
}
