import { useState, useEffect, useRef } from 'react';
import { Send, User, MessageCircle, Paperclip, X, Mic, File } from 'lucide-react';
import api from '../../api/axios';

const CourseForum = ({ courseId, currentUser }) => {
    const [messages, setMessages] = useState([]);
    const [newMessage, setNewMessage] = useState('');
    const [attachment, setAttachment] = useState(null);
    const [loading, setLoading] = useState(true);
    const [sending, setSending] = useState(false);

    // Refs
    const messagesEndRef = useRef(null);
    const fileInputRef = useRef(null);
    const chatContainerRef = useRef(null);

    // 1. Fetch Messages
    const fetchMessages = async (isBackgroundUpdate = false) => {
        try {
            const res = await api.get(`/community/courses/${courseId}/messages`);
            const newMessages = res.data.data.data || [];

            setMessages(prev => {
                // 🛡️ Protection: If we are currently sending a message (optimistic UI), 
                // DO NOT let the background poller overwrite our state.
                const hasPending = prev.some(m => m.is_sending);
                if (isBackgroundUpdate && hasPending) {
                    return prev;
                }

                if (isBackgroundUpdate && newMessages.length === prev.length) {
                    return prev;
                }
                return newMessages;
            });

        } catch (error) {
            console.error("Failed to load chat", error);
        } finally {
            setLoading(false);
        }
    };

    // Initial Load & Polling
    useEffect(() => {
        fetchMessages(false);
        const interval = setInterval(() => fetchMessages(true), 5000);
        return () => clearInterval(interval);
    }, [courseId]);

    // Smart Auto-Scroll
    useEffect(() => {
        if (messagesEndRef.current && chatContainerRef.current) {
            const { scrollTop, scrollHeight, clientHeight } = chatContainerRef.current;
            const isNearBottom = scrollHeight - scrollTop - clientHeight < 100;

            if (isNearBottom || messages.length < 5) {
                messagesEndRef.current.scrollIntoView({ behavior: "smooth", block: "nearest" });
            }
        }
    }, [messages]);

    // 2. Handle File Selection
    const handleFileSelect = (e) => {
        if (e.target.files && e.target.files[0]) {
            setAttachment(e.target.files[0]);
        }
    };

    // 3. Send Message
    const handleSend = async (e) => {
        e.preventDefault();
        if (!newMessage.trim() && !attachment) return;

        setSending(true);
        try {
            // Optimistic Update
            const tempId = Date.now();
            let tempType = 'file';
            if (attachment) {
                if (attachment.type.startsWith('image')) tempType = 'image';
                else if (attachment.type.startsWith('audio') || attachment.type === 'audio/webm') tempType = 'audio';
            }

            const tempMsg = {
                id: tempId,
                content: newMessage,
                user: currentUser,
                created_at: new Date().toISOString(),
                is_sending: true,
                attachment_url: attachment ? URL.createObjectURL(attachment) : null,
                attachment_type: attachment ? tempType : null
            };

            setMessages(prev => [...prev, tempMsg]);

            // Force scroll
            setTimeout(() => {
                messagesEndRef.current?.scrollIntoView({ behavior: "smooth" });
            }, 100);

            const formData = new FormData();
            if (newMessage) formData.append('content', newMessage);
            if (attachment) formData.append('file', attachment);

            // Reset UI
            setNewMessage('');
            setAttachment(null);
            if (fileInputRef.current) fileInputRef.current.value = '';

            const res = await api.post(`/community/courses/${courseId}/messages`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            // Stabilize optimistic message with real server data
            if (res.data && res.data.data) {
                const savedMessage = res.data.data;
                setMessages(prev => prev.map(m => m.id === tempId ? savedMessage : m));
            } else {
                fetchMessages();
            }

        } catch (error) {
            console.error("Failed to send message", error);
            alert("Could not send message.");
        } finally {
            setSending(false);
        }
    };

    // Render Logic
    const renderAttachment = (msg) => {
        if (!msg.attachment_url) return null;

        if (msg.attachment_type === 'image') {
            return (
                <div className="mt-2 mb-1">
                    <a href={msg.attachment_url} download target="_blank" rel="noopener noreferrer">
                        <img src={msg.attachment_url} alt="image" className="max-w-[200px] rounded-lg border border-slate-200 hover:opacity-90 transition cursor-pointer" />
                    </a>
                </div>
            );
        }

        if (msg.attachment_type === 'audio') {
            return (
                <div className="mt-2 mb-1 min-w-[200px] flex items-center gap-2">
                    <audio controls src={msg.attachment_url} className="w-full h-8" />
                </div>
            );
        }

        if (msg.attachment_type === 'video') {
            return (
                <div className="mt-2 mb-1">
                    <video src={msg.attachment_url} controls className="max-w-[200px] rounded-lg" />
                </div>
            );
        }

        return (
            <a href={msg.attachment_url} target="_blank" rel="noopener noreferrer" className="flex items-center gap-2 mt-2 bg-slate-100 p-2 rounded-lg text-xs font-semibold hover:bg-slate-200 transition text-slate-700">
                <File size={16} />
                <span className="truncate max-w-[150px]">View Attachment</span>
            </a>
        );
    };

    if (loading) return <div className="p-8 text-center text-slate-500">Loading Community...</div>;

    return (
        <div className="flex flex-col h-[600px] bg-[#e5ddd5] border rounded-xl overflow-hidden shadow-sm relative">
            <div className="absolute inset-0 opacity-10 pointer-events-none" style={{ backgroundImage: 'url("https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png")' }}></div>

            {/* Header */}
            <div className="bg-[#f0f2f5] px-4 py-3 border-b flex items-center justify-between z-10">
                <div className="flex items-center gap-3">
                    <div className="bg-primary/10 p-2 rounded-full">
                        <MessageCircle size={20} className="text-primary" />
                    </div>
                    <div>
                        <h3 className="font-bold text-slate-800 text-sm">Course Community</h3>
                        <p className="text-[11px] text-slate-500">{messages.length} messages</p>
                    </div>
                </div>
            </div>

            {/* Messages Area */}
            <div ref={chatContainerRef} className="flex-1 overflow-y-auto p-4 space-y-2 z-10 scrollbar-thin scrollbar-thumb-slate-300">
                {messages.length === 0 && (
                    <div className="text-center text-slate-500 bg-white/80 py-2 px-4 rounded-full mx-auto w-fit text-xs mt-10 shadow-sm">
                        No messages yet. Start the conversation!
                    </div>
                )}

                {messages.map((msg) => {
                    const isMe = msg.user?.id === currentUser?.id;
                    return (
                        <div key={msg.id} className={`flex w-full ${isMe ? 'justify-end' : 'justify-start'}`}>
                            <div className={`max-w-[75%] relative group flex items-end gap-1 ${isMe ? 'flex-row-reverse' : 'flex-row'}`}>
                                <div className="shrink-0 mb-1">
                                    {msg.user?.avatar ? (
                                        <img src={msg.user.avatar} alt={msg.user.name} className="w-6 h-6 rounded-full border border-white shadow-sm" />
                                    ) : (
                                        <div className="w-6 h-6 rounded-full bg-slate-300 flex items-center justify-center text-white">
                                            <User size={12} />
                                        </div>
                                    )}
                                </div>

                                <div className={`px-2 py-1.5 shadow-sm text-sm relative
                                    ${isMe
                                        ? 'bg-[#d9fdd3] rounded-lg rounded-tr-none text-slate-800'
                                        : 'bg-white rounded-lg rounded-tl-none text-slate-800'
                                    }
                                `}>
                                    {!isMe && (
                                        <p className="text-[10px] font-bold text-orange-600 mb-0.5 leading-tight">
                                            {msg.user?.name || 'User'}
                                        </p>
                                    )}

                                    {msg.content && <p className="whitespace-pre-wrap leading-snug">{msg.content}</p>}
                                    {renderAttachment(msg)}

                                    <div className="flex items-center justify-end gap-1 mt-0.5">
                                        <span className={`text-[9px] ${isMe ? 'text-slate-500' : 'text-slate-400'}`}>
                                            {msg.is_sending ? 'Sending...' : new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    );
                })}
                <div ref={messagesEndRef} />
            </div>

            {/* Input Area */}
            <div className="bg-[#f0f2f5] p-2 z-10">
                {attachment && (
                    <div className="flex items-center gap-3 px-4 py-2 mb-2 bg-white rounded-lg border border-slate-200 shadow-sm mx-1 animate-in slide-in-from-bottom-2">
                        {/* Show Mic icon if it's an audio file, otherwise Paperclip */}
                        {attachment.type.startsWith('audio') ? <Mic size={18} className="text-red-500" /> : <Paperclip size={18} className="text-blue-500" />}
                        <div className="flex-1 overflow-hidden">
                            <p className="text-xs font-bold text-slate-700 truncate">{attachment.name}</p>
                            <p className="text-[10px] text-slate-500 uppercase">{attachment.type.split('/')[1]}</p>
                        </div>
                        <button onClick={() => { setAttachment(null); fileInputRef.current.value = ''; }} className="p-1 hover:bg-slate-100 rounded-full text-slate-400 hover:text-red-500">
                            <X size={16} />
                        </button>
                    </div>
                )}

                <div className="flex items-end gap-2">
                    <button onClick={() => fileInputRef.current?.click()} className="p-3 text-slate-500 hover:bg-slate-200 rounded-full transition">
                        <Paperclip size={20} />
                    </button>
                    <input type="file" ref={fileInputRef} onChange={handleFileSelect} className="hidden" />

                    <input
                        type="text"
                        value={newMessage}
                        onChange={(e) => setNewMessage(e.target.value)}
                        onKeyDown={(e) => { if (e.key === 'Enter' && !e.shiftKey) handleSend(e); }}
                        placeholder="Type a message..."
                        className="flex-1 bg-white border-none focus:ring-0 rounded-xl px-4 py-3 text-sm shadow-sm"
                    />

                    <button
                        onClick={handleSend}
                        disabled={sending || (!newMessage && !attachment)}
                        className={`p-3 rounded-full shadow-sm transition ${newMessage || attachment ? 'bg-primary text-white hover:bg-violet-700' : 'bg-slate-200 text-slate-400'}`}
                    >
                        <Send size={20} />
                    </button>
                </div>
            </div>
        </div>
    );
};

export default CourseForum;
