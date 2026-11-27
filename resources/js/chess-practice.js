import { Chess } from 'chess.js';

const boardElement = document.getElementById('chess-board');

if (boardElement) {
    const statusElement = document.getElementById('chess-status');
    const undoButton = document.getElementById('chess-undo');
    const resetButton = document.getElementById('chess-reset');
    const files = 'abcdefgh';
    const symbols = {
        w: { k: '♔', q: '♕', r: '♖', b: '♗', n: '♘', p: '♙' },
        b: { k: '♚', q: '♛', r: '♜', b: '♝', n: '♞', p: '♟' },
    };
    const pieceNames = {
        k: 'king',
        q: 'queen',
        r: 'rook',
        b: 'bishop',
        n: 'knight',
        p: 'pawn',
    };

    let game = new Chess();
    let selectedSquare = null;
    let legalTargets = new Set();
    let focusedSquare = 'e2';

    function currentColorName() {
        return game.turn() === 'w' ? 'White' : 'Black';
    }

    function announceTurn(prefix = '') {
        const turn = currentColorName();
        const checkMessage = game.isCheck() ? ` ${turn} is in check.` : '';

        statusElement.textContent = `${prefix}Step 1: ${turn} to move. Choose a ${turn.toLowerCase()} piece.${checkMessage}`;
    }

    function renderBoard() {
        const squares = game.board();
        const restoreFocus = boardElement.contains(document.activeElement);
        boardElement.replaceChildren();

        squares.forEach((rank, rowIndex) => {
            const rowElement = document.createElement('div');
            rowElement.className = 'chess-practice-row';
            rowElement.setAttribute('role', 'row');

            rank.forEach((piece, columnIndex) => {
                const square = `${files[columnIndex]}${8 - rowIndex}`;
                const cell = document.createElement('div');
                const button = document.createElement('button');
                const isLightSquare = (rowIndex + columnIndex) % 2 === 0;
                const isLegalTarget = legalTargets.has(square);

                cell.setAttribute('role', 'gridcell');
                cell.setAttribute('aria-selected', selectedSquare === square ? 'true' : 'false');
                button.type = 'button';
                button.className = 'chess-square';
                button.dataset.square = square;
                button.tabIndex = square === focusedSquare ? 0 : -1;
                button.style.backgroundColor = isLightSquare ? '#f0eadc' : '#9aaf9b';

                if (selectedSquare === square) {
                    button.classList.add('is-selected');
                }

                if (isLegalTarget) {
                    button.classList.add('is-legal');
                }

                if (piece) {
                    const color = piece.color === 'w' ? 'White' : 'Black';
                    button.classList.add('has-piece');
                    button.textContent = symbols[piece.color][piece.type];
                    button.setAttribute('aria-label', `${color} ${pieceNames[piece.type]} on ${square}${isLegalTarget ? ', legal move destination' : ''}`);
                    button.style.color = piece.color === 'w' ? '#fff' : '#202a22';
                    button.style.textShadow = piece.color === 'w'
                        ? '-1px -1px 0 #34433a, 1px -1px 0 #34433a, -1px 1px 0 #34433a, 1px 1px 0 #34433a'
                        : 'none';
                } else {
                    button.setAttribute('aria-label', `${square}${isLegalTarget ? ', legal move destination' : ', empty square'}`);
                }

                cell.appendChild(button);
                rowElement.appendChild(cell);
            });

            boardElement.appendChild(rowElement);
        });

        undoButton.disabled = game.history().length === 0;
        undoButton.setAttribute('aria-label', 'Undo the last chess move');
        if (restoreFocus) {
            boardElement.querySelector(`[data-square="${focusedSquare}"]`)?.focus();
        }
    }

    function finishOrAnnounceMove(move) {
        if (game.isCheckmate()) {
            statusElement.textContent = `Move complete: ${move.san}. Checkmate. The game has ended. Start a new game whenever you are ready.`;
        } else if (game.isStalemate()) {
            statusElement.textContent = `Move complete: ${move.san}. The game is a stalemate. Start a new game whenever you are ready.`;
        } else if (game.isDraw()) {
            statusElement.textContent = `Move complete: ${move.san}. The game is a draw. Start a new game whenever you are ready.`;
        } else {
            announceTurn(`Move complete: ${move.san}. `);
        }
    }

    function chooseSquare(square) {
        const piece = game.get(square);

        if (selectedSquare && legalTargets.has(square)) {
            const move = game.move({
                from: selectedSquare,
                to: square,
                promotion: 'q',
            });

            selectedSquare = null;
            legalTargets = new Set();
            focusedSquare = square;
            finishOrAnnounceMove(move);
            renderBoard();
            return;
        }

        if (piece && piece.color === game.turn() && !game.isGameOver()) {
            selectedSquare = square;
            legalTargets = new Set(game.moves({ square, verbose: true }).map((move) => move.to));
            focusedSquare = square;

            if (legalTargets.size === 0) {
                statusElement.textContent = `The ${pieceNames[piece.type]} on ${square} has no legal moves now. Choose another ${currentColorName().toLowerCase()} piece.`;
            } else {
                statusElement.textContent = `Step 2: Choose one of the highlighted squares for the ${pieceNames[piece.type]} on ${square}.`;
            }

            renderBoard();
            return;
        }

        if (game.isGameOver()) {
            statusElement.textContent = 'The game has ended. Start a new game whenever you are ready.';
        } else {
            selectedSquare = null;
            legalTargets = new Set();
            focusedSquare = square;
            statusElement.textContent = `That is not a legal move. Choose a highlighted square or another ${currentColorName().toLowerCase()} piece.`;
            renderBoard();
        }
    }

    boardElement.addEventListener('click', (event) => {
        const squareButton = event.target.closest('[data-square]');
        if (squareButton) {
            focusedSquare = squareButton.dataset.square;
            chooseSquare(focusedSquare);
        }
    });

    boardElement.addEventListener('keydown', (event) => {
        const directions = {
            ArrowUp: [0, 1],
            ArrowDown: [0, -1],
            ArrowLeft: [-1, 0],
            ArrowRight: [1, 0],
        };
        const direction = directions[event.key];
        if (!direction) {
            return;
        }

        event.preventDefault();
        const column = files.indexOf(focusedSquare[0]) + direction[0];
        const rank = Number(focusedSquare[1]) + direction[1];
        if (column < 0 || column > 7 || rank < 1 || rank > 8) {
            return;
        }

        focusedSquare = `${files[column]}${rank}`;
        renderBoard();
        boardElement.querySelector(`[data-square="${focusedSquare}"]`)?.focus();
    });

    undoButton.addEventListener('click', () => {
        const move = game.undo();
        selectedSquare = null;
        legalTargets = new Set();

        if (move) {
            focusedSquare = move.from;
            announceTurn('The last move was undone. ');
            renderBoard();
            boardElement.querySelector(`[data-square="${focusedSquare}"]`)?.focus();
        }
    });

    resetButton.addEventListener('click', () => {
        game = new Chess();
        selectedSquare = null;
        legalTargets = new Set();
        focusedSquare = 'e2';
        announceTurn('New game started. ');
        renderBoard();
        boardElement.querySelector(`[data-square="${focusedSquare}"]`)?.focus();
    });

    renderBoard();
}
