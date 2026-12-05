<?php
namespace Cylancer\CyMessageboard\Controller;

use Cylancer\CyMessageboard\Domain\Model\FrontendUser;
use Cylancer\CyMessageboard\Domain\Model\Message;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use Cylancer\CyMessageboard\Service\FrontendUserService;
use Cylancer\CyMessageboard\Service\MessageHtmlSanitizerService;
use Cylancer\CyMessageboard\Domain\Repository\MessageRepository;

/**
 *
 * This file is part of the "Message board" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */
class BoardController extends ActionController
{
    private const DEFAULT_ONLINE_TIME = 30;

    private const DEFAULT_IMAGE_WIDTH = 1024;

    // Size of the HTML including the embedded images
    private const MAX_MESSAGE_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private readonly FrontendUserService $frontendUserService,
        private readonly MessageRepository $messageRepository,
        private readonly MessageHtmlSanitizerService $sanitizer
    ) {
    }

    public function showAction(): ResponseInterface
    {
        $currentUser = $this->frontendUserService->getCurrentUser();
        if ($currentUser !== null) {
            $messages = [];
            $currentUserMessage = null;

            foreach ($this->messageRepository->findAll() as $message) {
                if ($message->getUser()?->getUid() === $currentUser->getUid()) {
                    $currentUserMessage = $message;
                }
                $messages[] = $message;
            }

            $this->view->assign('isCurrentUserMessagePersistent', $currentUserMessage !== null);
            if ($currentUserMessage === null) {
                $currentUserMessage = new Message();
                $currentUserMessage->setUser($currentUser);
                $currentUserMessage->setTimestamp(new \DateTime());
            }

            $this->view->assign('currentUserMessage', $currentUserMessage);
            $this->view->assign('messages', $messages);
            $this->view->assign('currentUser', $currentUser);
            $this->view->assign('userLink', $this->settings['userLink'] ?? '');
            $this->view->assign('maxImageWidth', (int)($this->settings['imageWidth'] ?? 0) ?: self::DEFAULT_IMAGE_WIDTH);
        }
        return $this->htmlResponse();
    }

    public function saveAction(Message $currentUserMessage): ResponseInterface
    {
        $currentUser = $this->frontendUserService->getCurrentUser();
        if ($currentUser === null) {
            return $this->redirect('show');
        }

        $text = $this->sanitizer->sanitize((string)$currentUserMessage->getText());
        if (strlen($text) > self::MAX_MESSAGE_BYTES) {
            $this->addFlashMessage(
                (string)LocalizationUtility::translate('messageboard.error.tooLarge', 'CyMessageboard'),
                '',
                ContextualFeedbackSeverity::ERROR
            );
            return $this->redirect('show');
        }
        if ($text === '') {
            $this->removeMessagesOf($currentUser);
            return $this->redirect('show');
        }

        $message = $this->messageRepository->findOneBy(['user' => $currentUser]);
        $isUpdate = $message !== null;
        $message ??= new Message();

        $timestamp = new \DateTime();
        $message->setUser($currentUser);
        $message->setText($text);
        $message->setTimestamp($timestamp);
        // A change which is not yet announced by the scheduler task stays marked
        $message->setChanged(($isUpdate && $message->getChanged()) || $message->_isDirty('text'));
        $message->setExpiryDate((clone $timestamp)->add(new \DateInterval('P' . $this->getOnlineTime() . 'D')));

        if ($isUpdate) {
            $this->messageRepository->update($message);
        } else {
            $this->messageRepository->add($message);
        }
        return $this->redirect('show');
    }

    public function removeAction(): ResponseInterface
    {
        $currentUser = $this->frontendUserService->getCurrentUser();
        // Deleting is only allowed by the form, not by following a link
        if ($currentUser !== null && $this->request->getMethod() === 'POST') {
            $this->removeMessagesOf($currentUser);
        }
        return $this->redirect('show');
    }

    private function removeMessagesOf(FrontendUser $user): void
    {
        foreach ($this->messageRepository->findBy(['user' => $user]) as $message) {
            $this->messageRepository->remove($message);
        }
    }

    private function getOnlineTime(): int
    {
        $onlineTime = (int)($this->settings['onlineTime'] ?? 0);
        return $onlineTime > 0 ? $onlineTime : self::DEFAULT_ONLINE_TIME;
    }
}
