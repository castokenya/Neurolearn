import { Chess } from 'chess.js';
import { Chessboard, BORDER_TYPE, INPUT_EVENT_TYPE } from 'cm-chessboard';
import { Markers, MARKER_TYPE } from 'cm-chessboard/src/extensions/markers/Markers.js';
import { Accessibility } from 'cm-chessboard/src/extensions/accessibility/Accessibility.js';
import piecesUrl from 'cm-chessboard/assets/pieces/standard.svg?url';
import markersUrl from 'cm-chessboard/assets/extensions/markers/markers.svg?url';
import 'cm-chessboard/assets/chessboard.css';

const boards = new Map();
const pieceNames = {
    p: 'pawn',
    n: 'knight',
    b: 'bishop',
    r: 'rook',
    q: 'queen',
    k: 'king',
};

function playerName(color) {
    return color === 'w' ? 'White' : 'Black';
}

function statusAfterMove(game, move) {
    if (game.isCheckmate()) {
        return `Move complete: ${move.san}. Checkmate. ${playerName(game.turn() === 'w' ? 'b' : 'w')} wins. The game has ended.`;
    }

    if (game.isStalemate()) {
        return `Move complete: ${move.san}. Stalemate. The game has ended.`;
    }

    if (game.isDraw()) {
        return `Move complete: ${move.san}. The game is a draw.`;
    }

    const turn = playerName(game.turn());
    const check = game.isCheck() ? ` ${turn} is in check.` : '';
    return `Move complete: ${move.san}. Step 1: ${turn} to move. Choose a ${turn.toLowerCase()} piece.${check}`;
}

function createChessGame(container) {
    const id = container.dataset.chessboardId;
    const status = document.getElementById(`chess-status-${id}`);
    const game = new Chess();
    const board = new Chessboard(container, {
        position: game.fen(),
        responsive: true,
        assetsCache: false,
        style: {
            cssClass: 'green',
            borderType: BORDER_TYPE.thin,
            showCoordinates: true,
            pieces: { file: piecesUrl },
        },
        extensions: [
            {
                class: Markers,
                props: { autoMarkers: null, sprite: markersUrl },
            },
            {
                class: Accessibility,
                props: {
                    movePieceForm: false,
                    boardAsTable: false,
                    piecesAsList: false,
                    keyboardMoveInput: true,
                },
            },
        ],
    });

    let legalMoves = [];

    function clearMoveMarkers() {
        board.removeMarkers(MARKER_TYPE.dot);
        board.removeMarkers(MARKER_TYPE.bevel);
    }

    function setStatus(message) {
        status.textContent = message;
    }

    function reset() {
        game.reset();
        legalMoves = [];
        clearMoveMarkers();
        board.setPosition(game.fen());
        setStatus('New game started. Step 1: White to move. Choose a white piece.');
    }

    board.enableMoveInput((event) => {
        if (event.type === INPUT_EVENT_TYPE.moveInputStarted) {
            clearMoveMarkers();

            if (game.isGameOver()) {
                setStatus('The game has ended. Reset the board to play again.');
                return false;
            }

            const piece = game.get(event.squareFrom);
            if (!piece || piece.color !== game.turn()) {
                setStatus(`It is ${playerName(game.turn())}'s turn. Choose one of their pieces.`);
                return false;
            }

            legalMoves = game.moves({ square: event.squareFrom, verbose: true });
            if (!legalMoves.length) {
                setStatus(`The ${pieceNames[piece.type]} on ${event.squareFrom} has no legal moves. Choose another piece.`);
                return false;
            }

            board.addLegalMovesMarkers(legalMoves);
            setStatus(`Step 2: Choose a highlighted square for the ${pieceNames[piece.type]} on ${event.squareFrom}.`);
            return true;
        }

        if (event.type === INPUT_EVENT_TYPE.validateMoveInput) {
            const legalMove = legalMoves.find((move) =>
                move.from === event.squareFrom && move.to === event.squareTo
            );

            if (!legalMove) {
                const targetPiece = game.get(event.squareTo);
                if (!targetPiece || targetPiece.color !== game.turn()) {
                    setStatus('That is not a legal move. Choose one of the highlighted squares or another piece.');
                }
                return false;
            }

            const move = game.move({
                from: legalMove.from,
                to: legalMove.to,
                promotion: 'q',
            });
            clearMoveMarkers();
            legalMoves = [];
            setStatus(statusAfterMove(game, move));
            return true;
        }

        if (event.type === INPUT_EVENT_TYPE.moveInputFinished) {
            clearMoveMarkers();
            board.setPosition(game.fen());
            legalMoves = [];
        }
    });

    const state = { reset };
    boards.set(id, state);

    return state;
}

document.querySelectorAll('[data-chessboard-id]').forEach(createChessGame);

window.resetClubChessBoard = (id) => {
    boards.get(String(id))?.reset();
};
