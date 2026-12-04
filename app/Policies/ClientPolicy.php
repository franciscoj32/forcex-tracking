<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

/**
 * Cartera comercial (Clientes, Prospectos, Seguimiento):
 * - Gerencia: ve y gestiona todo, y reasigna el Comercial de cada cuenta.
 * - Comercial: ve todos los clientes y solo sus prospectos y seguimientos;
 *   edita y mueve de etapa las cuentas que son suyas.
 * - Customer y Operaciones: solo ven los clientes (los que ya compraron).
 * No hay aprobacion de la Gerencia.
 */
class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isInternal();
    }

    /** Listas de Prospectos y Seguimiento. */
    public function viewPipeline(User $user): bool
    {
        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_COMERCIAL]);
    }

    public function view(User $user, Client $client): bool
    {
        if (! $user->isInternal()) {
            return false;
        }

        return $user->isAdmin() || $client->isCustomerStage() || $this->owns($user, $client);
    }

    public function create(User $user): bool
    {
        return $user->hasRole([User::ROLE_ADMIN, User::ROLE_COMERCIAL]);
    }

    public function update(User $user, Client $client): bool
    {
        return $user->isAdmin() || $this->owns($user, $client);
    }

    /** Mover entre Prospecto y Seguimiento. Un cliente ya no vuelve atras. */
    public function changeStage(User $user, Client $client): bool
    {
        return $client->isOpenStage() && $this->update($user, $client);
    }

    /** Asignar la cuenta a otro Comercial. */
    public function reassign(User $user, Client $client): bool
    {
        return $user->isAdmin();
    }

    /** Se conserva por compatibilidad: ya no se usa la aprobacion. */
    public function approve(User $user, Client $client): bool
    {
        return $user->isAdmin();
    }

    /** Contactos: quien lleva la cuenta y, en los clientes, tambien el Customer. */
    public function manageContacts(User $user, Client $client): bool
    {
        if ($user->isAdmin() || $this->owns($user, $client)) {
            return true;
        }

        return $client->isCustomerStage() && $user->hasRole([User::ROLE_COMERCIAL, User::ROLE_CUSTOMER]);
    }

    /** La Gerencia borra cualquiera; el Comercial, sus prospectos y seguimientos. */
    public function delete(User $user, Client $client): bool
    {
        return $user->isAdmin() || ($client->isOpenStage() && $this->owns($user, $client));
    }

    private function owns(User $user, Client $client): bool
    {
        return $user->isComercial() && (int) $client->comercial_id === (int) $user->id;
    }
}
