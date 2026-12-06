<?php

declare(strict_types=1);

/*
 * This file is part of Pitlane.
 *
 * (c) Maxime Valin
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Controller;

use App\Dto\AccountFormData;
use App\Dto\ProfileFormData;
use App\Entity\User;
use App\Form\AccountType;
use App\Form\ProfileType;
use App\Repository\UserRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

/**
 * Self-service account settings: any signed-in user editing their own profile, email or password. There
 * is no subject-based access decision here — the acted-on user is always the current session's own
 * account — so this deliberately does not go through a voter. While impersonating, the page is
 * read-only: the account belongs to someone else, who alone may change it.
 */
final class AccountController extends AbstractController
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly UserPasswordHasherInterface $userPasswordHasher,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route(path: '/account', name: 'app_account_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[CurrentUser] User $user): Response
    {
        $impersonating = $this->isGranted('IS_IMPERSONATOR');
        if ($impersonating && $request->isMethod(Request::METHOD_POST)) {
            throw $this->createAccessDeniedException('The account is read-only while impersonating.');
        }

        // Profile (name, driver code, language) saves without the current password; the e-mail and
        // password form below still asks for it. Each form posts under its own name, so only the
        // submitted one is handled.
        $profileFormData = ProfileFormData::fromUser($user);
        $profileForm = $this->createForm(ProfileType::class, $profileFormData, ['disabled' => $impersonating]);
        $profileForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            $profileFormData->applyTo($user);
            $this->userRepository->save($user);

            $this->addFlash('success', t('Profile updated.'));

            return $this->redirectToRoute('app_account_edit');
        }

        $accountFormData = AccountFormData::fromUser($user);

        $form = $this->createForm(AccountType::class, $accountFormData, ['disabled' => $impersonating]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->userPasswordHasher->isPasswordValid($user, $accountFormData->currentPassword)) {
                $form->get('currentPassword')->addError(new FormError($this->translator->trans('Current password is incorrect.', domain: 'validators')));
            } else {
                $accountFormData->applyTo($user);

                if ('' !== $accountFormData->newPassword) {
                    $user->setPassword($this->userPasswordHasher->hashPassword($user, $accountFormData->newPassword));
                }

                $this->userRepository->save($user);

                $this->addFlash('success', t('Account updated.'));

                return $this->redirectToRoute('app_account_edit');
            }
        }

        return $this->render('account/edit.html.twig', ['form' => $form, 'profileForm' => $profileForm, 'impersonating' => $impersonating]);
    }
}
