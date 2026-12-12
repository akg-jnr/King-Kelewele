//AI use : did all of the svg markup and a little debugging for the javascript section. so about 40% AI-assisted, 60% independently coded. 
    (() => {
    const logo = document.querySelector('header .brand .logo');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (!logo || reducedMotion.matches) return;

    const brand = logo.closest('.brand');
    if (getComputedStyle(brand).position === 'static') {
        brand.style.position = 'relative';
    }

    // The mascot sits above the header without moving the logo or text.
    const mascot = document.createElement('div');
    mascot.setAttribute('aria-hidden', 'true');
    Object.assign(mascot.style, {
        position: 'absolute',
        pointerEvents: 'none',
        lineHeight: '0',
        transformOrigin: 'center',
        opacity: '0',
        zIndex: '1'
    });

    mascot.innerHTML = `
        <svg xmlns="http://www.w3.org/2000/svg"
             viewBox="-84 -204 168 212"
             width="100%" height="100%" style="overflow:visible">
            <defs>
                <linearGradient id="king-peel" x1="0" x2="1" y1="0" y2="0">
                    <stop stop-color="#ffe078"/>
                    <stop offset=".55" stop-color="#ffc13b"/>
                    <stop offset="1" stop-color="#df9423"/>
                </linearGradient>
            </defs>

            <!-- Legs and feet -->
            <g fill="none" stroke="#21140c" stroke-width="5"
               stroke-linecap="round" stroke-linejoin="round">
                <path id="king-left-leg"/>
                <path id="king-right-leg"/>
            </g>

            <!-- Curved plantain and the dark tip -->
            <path d="M-33 -30 Q-29 -55 -9 -91 Q7 -120 7 -158
                     Q17 -165 38 -155 Q49 -65 0 -40
                     Q-17 -29 -31 -29 Z"
                  fill="url(#king-peel)" stroke="#27180e" stroke-width="2.5"/>
            <path d="M-27 -33 Q15 -65 30 -121"
                  fill="none" stroke="#d49325" stroke-width="2"/>
            <path d="M-34 -33 l6 -3 6 6 -5 3 -7 -2 Z"
                  fill="#824825" stroke="#27180e" stroke-width="2"/>

            <!-- Crown -->
            <g stroke="#26180d" stroke-width="2">
                <path d="M5 -158 L0 -193 L14 -178 L26 -196
                         L36 -179 L51 -190 L43 -155 Z" fill="#ffbf30"/>
                <path d="M5 -164 L44 -160 L42 -154 L5 -158 Z" fill="#ffda59"/>
                <g fill="#c84032">
                    <circle cx="0" cy="-193" r="3"/>
                    <circle cx="26" cy="-196" r="3"/>
                    <circle cx="51" cy="-190" r="3"/>
                </g>
                <circle cx="24" cy="-171" r="3" fill="#38a493"/>
            </g>

            <!-- Sunglasses and smile -->
            <g fill="#191715" stroke="#191715" stroke-width="2">
                <path d="M-6 -135 Q0 -138 12 -134 L10 -123
                         Q3 -116 -4 -124 Z"/>
                <path d="M15 -133 Q24 -135 35 -131 L32 -121
                         Q25 -113 17 -121 Z"/>
                <path d="M10 -132 Q13 -135 17 -131 M34 -130 L44 -128"
                      fill="none"/>
            </g>
            <path d="M1 -133 l-4 8 M25 -131 l-6 10"
                  stroke="#777" stroke-width="2"/>
            <path id="king-smile" fill="#fff0cb"
                  stroke="#241309" stroke-width="2"/>

            <!-- Each hand has a pointing finger and a raised thumb. -->
            <g fill="none" stroke="#21140c" stroke-width="5"
               stroke-linecap="round" stroke-linejoin="round">
                <path id="king-left-arm"/>
                <path id="king-right-arm"/>
            </g>
        </svg>`;

    brand.append(mascot);

    const parts = {};
    for (const path of mascot.querySelectorAll('path[id]')) {
        parts[path.id] = path;
    }

    function ease(value) {
        const t = Math.max(0, Math.min(1, value));
        return t * t * (3 - 2 * t);
    }

    function drawSide(side, direction, pose, stride) {
        const swing = direction * stride;
        const hip = direction * 11 - 5;
        const foot = hip + direction * 4 + swing;
        const footY = -2 - Math.max(0, -swing) * 0.45;

        parts[`king-${side}-leg`].setAttribute('d', `
            M ${hip} -38
            Q ${hip + swing * 0.5} -22 ${foot} ${footY}
            l ${direction * 8} 0
        `);

        const shoulder = direction < 0 ? -7 : 31;
        const elbow = shoulder + direction * (10 + 15 * pose) + swing * 0.4;
        const elbowY = -74 - 20 * pose;
        const hand = elbow + direction * (2 + 12 * pose);
        const handY = elbowY - 3 - 12 * pose;

        parts[`king-${side}-arm`].setAttribute('d', `
            M ${shoulder} -99
            Q ${shoulder + direction * 12} ${elbowY + 12} ${elbow} ${elbowY}
            L ${hand} ${handY}
            l ${direction * (3 + 11 * pose)} ${-2 - 3 * pose}
            M ${hand} ${handY}
            l ${-direction * 2} ${-2 - 7 * pose}
        `);
    }

    let startTime;

    function animate(now) {
        if (startTime === undefined) startTime = now;
        const seconds = (now - startTime) / 1000;

        if (seconds >= 3.2 || reducedMotion.matches) {
            mascot.remove();
            return;
        }

        // Raise both hands, hold the pose, then lower them to walk.
        const pose = ease(seconds / 0.3) *
                     (1 - ease((seconds - 1.05) / 0.32));
        const walk = ease((seconds - 1.25) / 1.8);
        const stride = Math.sin(walk * Math.PI * 8) *
                       Math.sin(walk * Math.PI) * 13;

        drawSide('left', -1, pose, stride);
        drawSide('right', 1, pose, stride);
        parts['king-smile'].setAttribute('d', `
            M6 -111 Q14 ${-106 + 6 * pose} 23 -111
            Q14 ${-103 + 9 * pose} 6 -111 Z
        `);

        // Use the space to the left of the badge and finish at its centre.
        const badge = logo.getBoundingClientRect();
        const anchor = brand.getBoundingClientRect();
        const space = Math.min(150, Math.max(0, badge.left - 12));
        const size = Math.min(badge.height * 1.1, Math.max(24, space * 0.8));
        const centre = badge.left - anchor.left + badge.width / 2;
        const travel = Math.max(0, space + badge.width / 2 - size / 2);

        mascot.style.width = `${size}px`;
        mascot.style.height = `${size}px`;
        mascot.style.left = `${centre - size / 2 - travel * (1 - walk)}px`;
        mascot.style.top = `${
            badge.top - anchor.top + (badge.height - size) / 2 -
            Math.abs(stride) * 0.13
        }px`;
        mascot.style.transform = `scale(${1 - 0.6 * walk})`;
        mascot.style.opacity = String(
            ease(seconds / 0.16) * (1 - ease((seconds - 2.65) / 0.45))
        );

        requestAnimationFrame(animate);
    }

    requestAnimationFrame(animate);
    })();