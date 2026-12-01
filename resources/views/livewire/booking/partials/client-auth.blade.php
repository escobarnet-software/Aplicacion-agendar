{{-- Crear cuenta con DUI o entrar con teléfono/DUI. Requiere el trait ClientAccountForm. --}}
                    <p class="mt-5 text-[15px] leading-relaxed text-slate-700">Para reservar necesita una cuenta con su DUI. Es una sola vez y le sirve para ver y cambiar sus citas en cualquier negocio.</p>

                    <div class="mt-4 grid grid-cols-2 rounded-xl bg-slate-100 p-1" role="tablist">
                        <button type="button" role="tab" aria-selected="{{ $authMode === 'register' ? 'true' : 'false' }}" wire:click="$set('authMode', 'register')"
                            @class(['press h-11 rounded-lg text-[15px] font-medium', 'bg-white shadow-sm' => $authMode === 'register', 'text-slate-600' => $authMode !== 'register'])>Crear cuenta</button>
                        <button type="button" role="tab" aria-selected="{{ $authMode === 'login' ? 'true' : 'false' }}" wire:click="$set('authMode', 'login')"
                            @class(['press h-11 rounded-lg text-[15px] font-medium', 'bg-white shadow-sm' => $authMode === 'login', 'text-slate-600' => $authMode !== 'login'])>Ya tengo cuenta</button>
                    </div>

                    @if ($authMode === 'register')
                        <form wire:submit="registerClient" class="mt-4 grid gap-4" novalidate>
                            @foreach ([
                                ['name', 'Nombre completo (como en su DUI)', 'text', 'name', null],
                                ['dui', 'DUI', 'text', 'off', '01234567-8'],
                                ['phone', 'WhatsApp', 'tel', 'tel-national', '7000-0000'],
                                ['email', 'Correo electrónico', 'email', 'email', 'nombre@correo.com'],
                                ['password', 'Contraseña', 'password', 'new-password', null],
                                ['password_confirmation', 'Repita la contraseña', 'password', 'new-password', null],
                            ] as [$f, $label, $type, $auto, $ph])
                                <div>
                                    <label for="{{ $f }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                                    <input id="{{ $f }}" type="{{ $type }}" wire:model="{{ $f }}" autocomplete="{{ $auto }}" @if ($ph) placeholder="{{ $ph }}" @endif
                                        @if ($f === 'dui') inputmode="numeric" data-mask="dui" maxlength="10" @elseif ($f === 'phone') inputmode="numeric" data-mask="phone" maxlength="9" @endif
                                        class="field" @error($f) aria-invalid="true" aria-describedby="{{ $f }}-error" @enderror>
                                    @error($f)<p id="{{ $f }}-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                                    @if ($f === 'dui')<p class="mt-1.5 text-sm text-slate-600">El guion se pone solo. @if (config('saas.demo'))En esta demostración sirve cualquier DUI de 9 dígitos.@endif</p>@endif
                                    @if ($f === 'password')<p class="mt-1.5 text-sm text-slate-600">Mínimo 8 caracteres, con letras y números.</p>@endif
                                </div>
                            @endforeach
                            <p class="text-sm leading-relaxed text-slate-600">Su DUI se guarda cifrado y solo lo ve el negocio donde reserva, para confirmar su identidad.</p>
                            <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center rounded-xl text-base font-medium" wire:loading.attr="disabled" wire:target="registerClient">Crear cuenta y continuar</button>
                        </form>
                    @else
                        <form wire:submit="loginClient" class="mt-4 grid gap-4" novalidate>
                            <div>
                                <label for="loginEmail" class="mb-1.5 block text-sm font-medium">Teléfono o DUI</label>
                                <input id="loginEmail" type="text" wire:model="loginEmail" autocomplete="username" inputmode="numeric" data-mask="dui-or-phone" maxlength="10" placeholder="7000-0000 o 01234567-8" class="field" @error('loginEmail') aria-invalid="true" aria-describedby="loginEmail-error" @enderror>
                                @error('loginEmail')<p id="loginEmail-error" class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="loginPassword" class="mb-1.5 block text-sm font-medium">Contraseña</label>
                                <input id="loginPassword" type="password" wire:model="loginPassword" autocomplete="current-password" class="field">
                            </div>
                            <button type="submit" class="press brand-bg flex h-12 w-full items-center justify-center rounded-xl text-base font-medium" wire:loading.attr="disabled" wire:target="loginClient">Entrar y continuar</button>
                        </form>
                    @endif
