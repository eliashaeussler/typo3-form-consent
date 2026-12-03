<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS extension "form_consent".
 *
 * Copyright (C) 2021-2026 Elias Häußler <elias@haeussler.dev>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace EliasHaeussler\Typo3FormConsent\Tests\Functional\Event\Listener;

use EliasHaeussler\Typo3FormConsent as Src;
use PHPUnit\Framework;
use TYPO3\CMS\Core;
use TYPO3\CMS\Extbase;
use TYPO3\TestingFramework;

/**
 * InvokeFinishersListenerTest
 *
 * @author Konrad Michalik
 * @license GPL-2.0-or-later
 */
#[Framework\Attributes\CoversClass(Src\Event\Listener\InvokeFinishersListener::class)]
final class InvokeFinishersListenerTest extends TestingFramework\Core\Functional\FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'form',
        'install',
    ];

    protected array $testExtensionsToLoad = [
        'form_consent',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if ((new Core\Information\Typo3Version())->getMajorVersion() < 14) {
            self::markTestSkipped('Database form storage is only available as of TYPO3 v14.');
        }

        $this->createDatabaseForm();
        $this->initializeFrontendRequest();
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);

        parent::tearDown();
    }

    #[Framework\Attributes\Test]
    public function finisherVariantsAreFoundForFormsStoredInDatabase(): void
    {
        $subject = $this->get(Src\Event\Listener\InvokeFinishersListener::class);

        // The public approve event would also re-render the content element, which is out of scope here
        $method = new \ReflectionMethod($subject, 'areFinisherVariantsConfigured');

        self::assertTrue(
            $method->invoke($subject, '1', Src\Enums\ConsentCondition::Approval->condition()),
        );
    }

    private function initializeFrontendRequest(): void
    {
        $frontendTypoScript = new Core\TypoScript\FrontendTypoScript(new Core\TypoScript\AST\Node\RootNode(), [], [], []);
        $frontendTypoScript->setSetupArray([]);

        $request = (new Core\Http\ServerRequest('https://typo3-testing.local/'))
            ->withAttribute('applicationType', Core\Core\SystemEnvironmentBuilder::REQUESTTYPE_FE)
            ->withAttribute('frontend.typoscript', $frontendTypoScript);

        $GLOBALS['TYPO3_REQUEST'] = $request;

        $this->get(Extbase\Configuration\ConfigurationManagerInterface::class)->setRequest($request);
    }

    private function createDatabaseForm(): void
    {
        $configuration = [
            'type' => 'Form',
            'prototypeName' => 'standard',
            'finishers' => [
                [
                    'identifier' => 'Consent',
                    'options' => [],
                ],
            ],
            'variants' => [
                [
                    'identifier' => 'consent-approved',
                    'condition' => Src\Enums\ConsentCondition::Approval->condition(),
                    'finishers' => [
                        [
                            'identifier' => 'EmailToReceiver',
                            'options' => [],
                        ],
                    ],
                ],
            ],
        ];

        $this->get(Core\Database\ConnectionPool::class)->getConnectionForTable('form_definition')->insert(
            'form_definition',
            [
                'uid' => 1,
                'pid' => 0,
                'label' => 'Contact',
                'identifier' => 'contact',
                'configuration' => $configuration,
            ],
        );
    }
}
