<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Order;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\DocumentV2\Aggregate\DocumentFile\DocumentFileCollection;
use Shopware\Core\Checkout\DocumentV2\Aggregate\DocumentFile\DocumentFileEntity;
use Shopware\Core\Checkout\DocumentV2\DocumentCollection;
use Shopware\Core\Checkout\DocumentV2\DocumentEntity;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\ComponentFactory;
use Symfony\UX\TwigComponent\ComponentProperties;
use Symfony\UX\TwigComponent\ComponentRenderer;
use Symfony\UX\TwigComponent\ComponentStack;
use Symfony\UX\TwigComponent\ComponentTemplateFinder;
use Symfony\UX\TwigComponent\Twig\ComponentExtension;
use Symfony\UX\TwigComponent\Twig\ComponentLexer;
use Symfony\UX\TwigComponent\Twig\ComponentRuntime;
use Twig\Environment;
use Twig\Extra\Intl\IntlExtension;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Twig\ViUtilities;

final class DocumentsTest extends TestCase
{
    public function testLegacyDocumentIncludesFilenameSuffixAndA11yFile(): void
    {
        $document = $this->createDocument(
            id: 'doc-1',
            deepLinkCode: 'code-1',
            createdAt: new \DateTimeImmutable('2026-01-15 10:30:00'),
            config: [
                'filenamePrefix' => 'invoice_',
                'documentNumber' => '1000',
                'filenameSuffix' => '_final',
            ],
        );
        $document->setDocumentMediaFile($this->createMedia('m-pdf', 'ignored', 'pdf'));
        $document->setDocumentA11yMediaFile($this->createMedia('m-html', 'ignored', 'html'));

        $order = new OrderEntity();
        $order->setId('order-1');
        $order->setDocuments(new DocumentCollection([$document]));

        $html = $this->renderDocuments($order);

        self::assertStringContainsString(
            'href="/frontend.account.order.single.document?documentId=doc-1&amp;deepLinkCode=code-1&amp;fileType=pdf"',
            $html,
        );
        self::assertStringContainsString('invoice_1000_final_2026-01-15.pdf', $html);
        self::assertStringContainsString(
            'href="/frontend.account.order.single.document?documentId=doc-1&amp;deepLinkCode=code-1&amp;fileType=html"',
            $html,
        );
        self::assertStringContainsString('invoice_1000_final_2026-01-15.html', $html);
    }

    public function testLegacyDocumentWithoutFilenameSuffixAvoidsDoubleUnderscore(): void
    {
        $document = $this->createDocument(
            id: 'doc-2',
            deepLinkCode: 'code-2',
            createdAt: new \DateTimeImmutable('2026-02-20 08:00:00'),
            config: [
                'filenamePrefix' => 'invoice_',
                'documentNumber' => '1001',
                'filenameSuffix' => '',
            ],
        );
        $document->setDocumentMediaFile($this->createMedia('m-pdf', 'ignored', 'pdf'));
        $document->setDocumentFiles(new DocumentFileCollection());

        $order = new OrderEntity();
        $order->setId('order-1');
        $order->setDocuments(new DocumentCollection([$document]));

        $html = $this->renderDocuments($order);

        self::assertStringContainsString('invoice_1001_2026-02-20.pdf', $html);
        self::assertStringNotContainsString('1001__', $html);
    }

    public function testDocumentV2UsesDocumentFilesFormatAndMediaFilename(): void
    {
        $document = $this->createDocument(
            id: 'doc-v2',
            deepLinkCode: 'code-v2',
            createdAt: new \DateTimeImmutable('2026-03-10 12:00:00'),
            config: [
                'filenamePrefix' => 'legacy_',
                'documentNumber' => '9999',
                'filenameSuffix' => '_old',
            ],
        );
        $document->setDocumentMediaFile($this->createMedia('m-legacy', 'legacy-file', 'pdf'));

        $pdfFile = new DocumentFileEntity();
        $pdfFile->setId('df-1');
        $pdfFile->setDocumentFormat('pdf');
        $pdfFile->setMedia($this->createMedia('m-v2-pdf', 'invoice_2000', 'pdf'));

        $zugferdFile = new DocumentFileEntity();
        $zugferdFile->setId('df-2');
        $zugferdFile->setDocumentFormat('zugferd');
        $zugferdFile->setMedia($this->createMedia('m-v2-xml', 'invoice_2000_zugferd', 'xml'));

        $document->setDocumentFiles(new DocumentFileCollection([$pdfFile, $zugferdFile]));

        $order = new OrderEntity();
        $order->setId('order-1');
        $order->setDocuments(new DocumentCollection([$document]));

        $html = $this->renderDocuments($order);

        self::assertStringContainsString(
            'href="/frontend.account.order.single.document?documentId=doc-v2&amp;deepLinkCode=code-v2&amp;fileType=pdf"',
            $html,
        );
        self::assertStringContainsString('invoice_2000.pdf', $html);
        self::assertStringContainsString(
            'href="/frontend.account.order.single.document?documentId=doc-v2&amp;deepLinkCode=code-v2&amp;fileType=zugferd"',
            $html,
        );
        self::assertStringContainsString('invoice_2000_zugferd.xml', $html);
        self::assertStringNotContainsString('legacy_9999', $html);
    }

    public function testDocumentV2FiltersOutFilesWithoutMedia(): void
    {
        $validFile = (object) [
            'documentFormat' => 'pdf',
            'media' => $this->createMedia('m-1', 'valid_doc', 'pdf'),
        ];
        $emptyFile = (object) [
            'documentFormat' => 'html',
            'media' => null,
        ];

        $document = (object) [
            'id' => 'doc-mixed',
            'deepLinkCode' => 'code-mixed',
            'createdAt' => new \DateTimeImmutable('2026-03-11 09:00:00'),
            'config' => [],
            'documentFiles' => [$emptyFile, $validFile],
            'documentMediaFile' => null,
            'documentA11yMediaFile' => null,
        ];

        $order = (object) ['documents' => [$document]];

        $html = $this->renderDocuments($order);

        self::assertStringContainsString('valid_doc.pdf', $html);
        self::assertStringNotContainsString('fileType=html', $html);
    }

    public function testDocumentsAreOrderedNewestFirstByCreatedAt(): void
    {
        $older = $this->createDocument(
            id: 'doc-old',
            deepLinkCode: 'code-old',
            createdAt: new \DateTimeImmutable('2026-01-01 09:00:00'),
            config: ['filenamePrefix' => 'older_', 'documentNumber' => '1'],
        );
        $older->setDocumentMediaFile($this->createMedia('m-old', 'older', 'pdf'));

        $newer = $this->createDocument(
            id: 'doc-new',
            deepLinkCode: 'code-new',
            createdAt: new \DateTimeImmutable('2026-04-01 09:00:00'),
            config: ['filenamePrefix' => 'newer_', 'documentNumber' => '2'],
        );
        $newer->setDocumentMediaFile($this->createMedia('m-new', 'newer', 'pdf'));

        $order = new OrderEntity();
        $order->setId('order-1');
        $order->setDocuments(new DocumentCollection([$older, $newer]));

        $html = $this->renderDocuments($order);

        $newerPos = strpos($html, 'newer_2_2026-04-01.pdf');
        $olderPos = strpos($html, 'older_1_2026-01-01.pdf');

        self::assertNotFalse($newerPos);
        self::assertNotFalse($olderPos);
        self::assertLessThan($olderPos, $newerPos);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createDocument(
        string $id,
        string $deepLinkCode,
        \DateTimeInterface $createdAt,
        array $config,
    ): DocumentEntity {
        $document = new DocumentEntity();
        $document->setId($id);
        $document->setDeepLinkCode($deepLinkCode);
        $document->setCreatedAt($createdAt);
        $document->setConfig($config);

        return $document;
    }

    private function createMedia(string $id, string $fileName, string $fileExtension): MediaEntity
    {
        $media = new MediaEntity();
        $media->setId($id);
        $media->setFileName($fileName);
        $media->setFileExtension($fileExtension);

        return $media;
    }

    private function renderDocuments(object $order): string
    {
        $viewsDir = \dirname(__DIR__, 6) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $twig = new Environment(new ChainLoader([
            new ArrayLoader([
                'entry.html.twig' => '<twig:ViewsTheme:Order:Documents :order="order" />',
            ]),
            $fsLoader,
        ]));
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addExtension(new IntlExtension());
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => 'trans:' . $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));
        $twig->addFunction(new TwigFunction('path', static function (string $route, array $params = []): string {
            return '/' . $route . ($params !== [] ? '?' . http_build_query($params) : '');
        }));
        $twig->addFunction(new TwigFunction('vi_icon', static fn (string $name): string => ''));

        $twig->addGlobal('app', (object) [
            'request' => (object) ['locale' => 'en_GB'],
        ]);
        $twig->addGlobal('order', $order);

        $stack = new ComponentStack();
        $map = [
            'ViewsTheme:Order:Documents' => [
                'key' => 'ViewsTheme:Order:Documents',
                'template' => '@ViewsTheme/components/Order/Documents.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Button' => [
                'key' => 'ViewsTheme:Button',
                'template' => '@ViewsTheme/components/Button.html.twig',
                'anonymous' => true,
            ],
        ];

        $factory = new ComponentFactory(
            new ComponentTemplateFinder($twig, ''),
            new ServiceLocator([]),
            new PropertyAccessor(),
            new EventDispatcher(),
            $map,
            [],
            $twig,
        );
        $renderer = new ComponentRenderer(
            $twig,
            new EventDispatcher(),
            $factory,
            new ComponentProperties(new PropertyAccessor()),
            $stack,
        );
        $twig->addExtension(new ComponentExtension());
        $twig->addExtension(new ViUtilities($stack, $factory));
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            ComponentRuntime::class => static fn (): ComponentRuntime => new ComponentRuntime($renderer, new ServiceLocator([])),
        ]));

        return $twig->render('entry.html.twig');
    }
}
