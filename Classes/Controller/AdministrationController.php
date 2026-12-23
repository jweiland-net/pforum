<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/pforum.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Pforum\Controller;

use JWeiland\Pforum\Domain\Model\Post;
use JWeiland\Pforum\Domain\Model\Topic;
use JWeiland\Pforum\Domain\Repository\PostRepository;
use JWeiland\Pforum\Domain\Repository\TopicRepository;
use JWeiland\Pforum\Utility\TypeCaster;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Module\ModuleInterface;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3Fluid\Fluid\View\TemplateAwareViewInterface;
use TYPO3Fluid\Fluid\View\ViewInterface;

/**
 * Main controller to list and show postings/questions
 */
class AdministrationController extends ActionController
{
    private ModuleTemplate $moduleTemplate;

    public function __construct(
        private readonly TopicRepository $topicRepository,
        private readonly PostRepository $postRepository,
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly IconFactory $iconFactory,
        private readonly ComponentFactory $componentFactory,
    ) {}

    /**
     * Set up the doc header properly here
     *
     * @param ViewInterface $view
     */
    protected function initializeView($view): void
    {
        if ($view instanceof TemplateAwareViewInterface) {
            $this->createDocHeaderActionButtons();
            $this->createShortcutButton();
        }
    }

    protected function createDocHeaderActionButtons(): void
    {
        // Initializing Backend Module Template
        $this->moduleTemplate = $this->moduleTemplateFactory->create($this->request);

        $buttonBar = $this->moduleTemplate->getDocHeaderComponent()->getButtonBar();

        // Back Button Rendering for the Backend Module
        $uriBuilder = $this->uriBuilder;
        $button = $this->componentFactory->createLinkButton()
            ->setHref($uriBuilder->reset()->uriFor('index', [], 'Administration'))
            ->setTitle('Back')
            ->setIcon($this->iconFactory->getIcon('actions-view-go-back', IconSize::SMALL));
        $buttonBar->addButton($button, ButtonBar::BUTTON_POSITION_LEFT);
    }

    protected function createShortcutButton(): void
    {
        $module = $this->request->getAttribute('module');
        if (!$module instanceof ModuleInterface) {
            return;
        }

        $this->moduleTemplate->getDocHeaderComponent()->setShortcutContext(
            $module->getIdentifier(),
            $this->getLanguageService()->sL($module->getTitle()),
        );
    }

    public function indexAction(): ResponseInterface
    {
        return $this->moduleTemplate->renderResponse('Backend/Administration/Index');
    }

    public function listHiddenTopicsAction(): ResponseInterface
    {
        $this->moduleTemplate->assign('topics', $this->topicRepository->findAllHidden()->toArray());

        return $this->moduleTemplate->renderResponse('Backend/Administration/ListHiddenTopics');
    }

    public function listHiddenPostsAction(): ResponseInterface
    {
        $this->moduleTemplate->assign('posts', $this->postRepository->findAllHidden()->toArray());

        return $this->moduleTemplate->renderResponse('Backend/Administration/ListHiddenPosts');
    }

    public function activateTopicAction(): ResponseInterface
    {
        $uid = $this->getRecordUid();
        $topicRecord = $this->topicRepository->findHiddenObject($uid);
        if (!$topicRecord instanceof Topic) {
            $this->addFlashMessage(
                'The topic with UID ' . $uid . ' does not exist anymore.',
                'Topic not found',
                ContextualFeedbackSeverity::ERROR,
            );

            return $this->redirect('listHiddenTopics');
        }

        $topicRecord->setHidden(false);
        $this->topicRepository->update($topicRecord);
        $this->addFlashMessage(
            'Topic "' . $topicRecord->getTitle() . '" was activated.',
            'Topic activated',
            ContextualFeedbackSeverity::INFO,
            true,
        );

        return $this->redirect('listHiddenTopics');
    }

    public function activatePostAction(): ResponseInterface
    {
        $uid = $this->getRecordUid();
        $postRecord = $this->postRepository->findHiddenObject($uid);
        if (!$postRecord instanceof Post) {
            $this->addFlashMessage(
                'The post with UID ' . $uid . ' does not exist anymore.',
                'Post not found',
                ContextualFeedbackSeverity::ERROR,
            );

            return $this->redirect('listHiddenPosts');
        }

        $postRecord->setHidden(false);
        $this->postRepository->update($postRecord);
        $this->addFlashMessage(
            'Post "' . $postRecord->getTitle() . '" was activated.',
            'Post activated',
            ContextualFeedbackSeverity::INFO,
        );

        return $this->redirect('listHiddenPosts');
    }

    protected function getBackendUser(): BackendUserAuthentication
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new \RuntimeException('The backend module requires a backend user.', 1764000003);
        }

        return $backendUser;
    }

    private function getRecordUid(): int
    {
        return $this->request->hasArgument('record') ? TypeCaster::toInt($this->request->getArgument('record')) : 0;
    }

    private function getLanguageService(): LanguageService
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        if (!$languageService instanceof LanguageService) {
            throw new \RuntimeException('The backend module requires a language service.', 1764000004);
        }

        return $languageService;
    }
}
